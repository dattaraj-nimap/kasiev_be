<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVehicleRequest;
use App\Http\Requests\UpdateVehicleRequest;
use App\Http\Resources\VehicleResource;
use App\Models\Organisation;
use App\Models\Vehicle;
use App\Models\VehicleManufacturer;
use App\Models\VehicleModel;
use App\Support\SimplePdfDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminVehicleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:180'],
            'status' => ['sometimes', 'in:available,assigned,maintenance,retired,reserved,ready,complete'],
            'region_id' => ['sometimes', 'integer', 'exists:regions,id'],
            'region' => ['sometimes', 'string', 'max:120'],
            'model' => ['sometimes', 'string', 'max:120'],
            'category_id' => ['sometimes', 'integer', 'exists:vehicle_categories,id'],
            'category' => ['sometimes', 'string', 'max:120'],
            'date_from' => ['sometimes', 'date_format:Y-m-d'],
            'date_to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'agency_id' => ['sometimes', 'integer'],
            'unassigned' => ['sometimes', 'boolean', 'prohibited_with:agency_id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $organisation = $this->organisation();

        $vehicles = Vehicle::query()
            ->where('organisation_id', $organisation->getKey())
            ->with(['agency:id,name', 'region:id,name', 'activeLease.driver.user:id,name', 'currentAgencyAssignment'])
            ->when(isset($filters['agency_id']), fn (Builder $query) => $query->where('agency_id', $filters['agency_id']))
            ->when($filters['unassigned'] ?? false, fn (Builder $query) => $query->whereNull('agency_id'))
            ->when($filters['status'] ?? null, function (Builder $query, string $status): void {
                if ($status === 'ready') {
                    $query->where('status', 'available')->whereNull('agency_id');
                } elseif ($status === 'complete') {
                    $query->whereNotNull('agency_id');
                } else {
                    $query->where('status', $status);
                }
            })
            ->when($filters['region_id'] ?? null, fn (Builder $query, int $regionId) => $query->where('region_id', $regionId))
            ->when($filters['region'] ?? null, fn (Builder $query, string $region) => $query->whereHas('region', fn (Builder $regionQuery) => $regionQuery->where('name', $region)))
            ->when($filters['model'] ?? null, fn (Builder $query, string $model) => $query->where('model', $model))
            ->when($filters['category_id'] ?? null, fn (Builder $query, int $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $vehicleQuery) use ($search): void {
                    $vehicleQuery->where('registration_number', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('vin', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return VehicleResource::collection($vehicles);
    }

    public function stock(): JsonResponse
    {
        $stock = Vehicle::query()
            ->where('organisation_id', $this->organisation()->getKey())
            ->select('manufacturer', 'model')
            ->selectRaw(
                'SUM(CASE WHEN agency_id IS NULL AND status = ? AND reserved_for_quotation_id IS NULL THEN 1 ELSE 0 END) as available_for_quotation_quantity',
                ['available'],
            )
            ->selectRaw(
                'SUM(CASE WHEN agency_id IS NULL AND status = ? AND reserved_for_quotation_id IS NOT NULL THEN 1 ELSE 0 END) as reserved_quantity',
                ['reserved'],
            )
            ->selectRaw('SUM(CASE WHEN agency_id IS NOT NULL AND status = ? THEN 1 ELSE 0 END) as agency_available_quantity', ['available'])
            ->selectRaw('SUM(CASE WHEN agency_id IS NOT NULL AND status = ? THEN 1 ELSE 0 END) as leased_quantity', ['assigned'])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as maintenance_quantity', ['maintenance'])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as retired_quantity', ['retired'])
            ->groupBy('manufacturer', 'model')
            ->orderBy('manufacturer')
            ->orderBy('model')
            ->get();

        return response()->json(['data' => $stock]);
    }

    public function store(StoreVehicleRequest $request): JsonResponse
    {
        $organisation = $this->organisation();
        $values = $request->validated();
        $values = $this->applyVehicleCatalogue($values);
        if (! empty($values['registration_number'])) {
            $this->ensureRegistrationIsAvailable($organisation->getKey(), $values['registration_number']);
        }

        $attachment = $values['attachment'] ?? null;
        $gallery = $values['gallery'] ?? [];
        unset($values['attachment'], $values['gallery']);
        if ($attachment) {
            $values['attachment_path'] = $attachment->store('vehicle-documents', 'local');
            $values['attachment_name'] = $attachment->getClientOriginalName();
        }
        if ($gallery !== []) {
            $values['gallery_paths'] = collect($gallery)->map(fn ($file): string => $file->store('vehicle-gallery', 'local'))->all();
        }

        $vehicle = DB::transaction(function () use ($request, $organisation, $values): Vehicle {
            $vehicle = Vehicle::query()->create([
                ...$values,
                'organisation_id' => $organisation->getKey(),
                'agency_id' => null,
                'status' => 'available',
            ]);
            $this->recordAudit($request, $vehicle, 'vehicle.inventory_created', ['status' => 'available']);

            return $vehicle;
        });

        return response()->json([
            'message' => 'Vehicle added to the organisation inventory. Assign it to an agency when ready.',
            'data' => new VehicleResource($vehicle->load(['agency:id,name', 'region:id,name', 'currentAgencyAssignment', 'agencyAssignments.agency:id,name'])),
        ], 201);
    }

    public function show(Request $request, Vehicle $vehicle): VehicleResource
    {
        $this->ensureVehicleBelongsToOrganisation($vehicle);

        return new VehicleResource($vehicle->load([
            'agency:id,name',
            'region:id,name',
            'activeLease.driver.user:id,name',
            'currentAgencyAssignment',
            'agencyAssignments.agency:id,name',
        ]));
    }

    public function pdf(Vehicle $vehicle): Response
    {
        $this->ensureVehicleBelongsToOrganisation($vehicle);

        return SimplePdfDocument::download('vehicle-'.$vehicle->getKey().'.pdf', [
            'Vehicle inventory record', 'ID: '.$vehicle->getKey(), 'Name: '.($vehicle->name ?? ''),
            'Model: '.$vehicle->model, 'Manufacturer: '.($vehicle->manufacturer ?? ''), 'Category: '.($vehicle->category ?? ''), 'Year: '.($vehicle->year ?? ''),
            'VIN: '.($vehicle->vin ?? ''), 'Plate: '.($vehicle->registration_number ?? ''),
            'Registration stage: '.($vehicle->registration_state ?? ''), 'Certificate: '.($vehicle->registration_document_reference ?? ''),
            'Use: '.($vehicle->vehicle_use ?? ''), 'Motor kW: '.($vehicle->motor_kw ?? ''),
            'Battery serial: '.($vehicle->battery_serial ?? ''), 'Colour: '.($vehicle->color ?? ''),
            'Payload kg: '.($vehicle->payload_kg ?? ''), 'Battery percent: '.($vehicle->battery_percentage ?? ''),
            'Odometer km: '.($vehicle->odometer_km ?? ''), 'Condition: '.($vehicle->condition ?? ''),
            'Region ID: '.($vehicle->region_id ?? ''), 'Supplier: '.($vehicle->supplier ?? ''),
            'Warranty expiry: '.$vehicle->warranty_expiry?->toDateString(), 'Amount TZS: '.($vehicle->amount ?? ''),
            'Status: '.$vehicle->status, 'Notes: '.($vehicle->notes ?? ''),
        ]);
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): VehicleResource
    {
        $this->ensureVehicleBelongsToOrganisation($vehicle);
        $values = $request->validated();
        $values = $this->applyVehicleCatalogue($values, $vehicle);
        abort_if($values === [], 422, 'Provide at least one vehicle field to update.');

        if (! empty($values['registration_number']) && $values['registration_number'] !== $vehicle->registration_number) {
            $this->ensureRegistrationIsAvailable($vehicle->organisation_id, $values['registration_number'], $vehicle->getKey());
        }
        $attachment = $values['attachment'] ?? null;
        $gallery = $values['gallery'] ?? null;
        unset($values['attachment'], $values['gallery']);
        if ($attachment) {
            if ($vehicle->attachment_path) {
                Storage::disk('local')->delete($vehicle->attachment_path);
            }
            $values['attachment_path'] = $attachment->store('vehicle-documents', 'local');
            $values['attachment_name'] = $attachment->getClientOriginalName();
        }
        if ($gallery !== null) {
            $values['gallery_paths'] = collect($gallery)->map(fn ($file): string => $file->store('vehicle-gallery', 'local'))->all();
        }
        DB::transaction(function () use ($request, $vehicle, $values): void {
            $lockedVehicle = Vehicle::query()->whereKey($vehicle->getKey())->lockForUpdate()->firstOrFail();
            abort_if(
                $lockedVehicle->reserved_for_quotation_id !== null && isset($values['status']),
                409,
                'A reserved vehicle status is controlled by its quotation. Cancel the quotation to release the vehicle.',
            );
            if (isset($values['status'])) {
                abort_unless(! $lockedVehicle->activeLease()->exists(), 409, 'A vehicle with an active lease cannot change inventory status.');
            }
            $lockedVehicle->update($values);
            $this->recordAudit($request, $lockedVehicle, 'vehicle.updated', ['updated_fields' => array_keys($values)]);
        });

        return new VehicleResource($vehicle->refresh()->load([
            'agency:id,name',
            'region:id,name',
            'activeLease.driver.user:id,name',
            'currentAgencyAssignment',
            'agencyAssignments.agency:id,name',
        ]));
    }

    public function returnToInventory(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->ensureVehicleBelongsToOrganisation($vehicle);

        $vehicle = DB::transaction(function () use ($request, $vehicle): Vehicle {
            $lockedVehicle = Vehicle::query()->whereKey($vehicle->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedVehicle->agency_id !== null, 409, 'This vehicle is not assigned to an agency.');
            abort_unless(! $lockedVehicle->activeLease()->exists(), 409, 'End the active driver lease before returning this vehicle.');

            $assignment = $lockedVehicle->currentAgencyAssignment()->lockForUpdate()->firstOrFail();
            $assignment->update(['status' => 'ended', 'returned_at' => now()]);
            $lockedVehicle->update(['agency_id' => null, 'status' => 'available']);
            $this->recordAudit($request, $lockedVehicle, 'vehicle.returned_to_inventory', [
                'agency_id' => $assignment->agency_id,
                'contract_reference' => $assignment->contract_reference,
            ]);

            return $lockedVehicle->fresh();
        });

        return response()->json([
            'message' => 'Vehicle returned to the organisation inventory.',
            'data' => new VehicleResource($vehicle->load([
                'agency:id,name',
                'region:id,name',
                'currentAgencyAssignment',
                'agencyAssignments.agency:id,name',
            ])),
        ]);
    }

    public function attachment(Vehicle $vehicle): StreamedResponse
    {
        $this->ensureVehicleBelongsToOrganisation($vehicle);
        abort_unless($vehicle->attachment_path, 404);

        return Storage::disk('local')->download($vehicle->attachment_path, $vehicle->attachment_name ?? 'vehicle-document');
    }

    public function galleryItem(Vehicle $vehicle, string $file): StreamedResponse
    {
        $this->ensureVehicleBelongsToOrganisation($vehicle);
        $path = collect($vehicle->gallery_paths ?? [])->first(fn (string $storedPath): bool => basename($storedPath) === $file);
        abort_unless($path, 404);

        return Storage::disk('local')->download($path);
    }

    private function organisation(): Organisation
    {
        return Organisation::query()->firstOrFail();
    }

    private function ensureVehicleBelongsToOrganisation(Vehicle $vehicle): void
    {
        abort_unless($vehicle->organisation_id === Organisation::query()->value('id'), 404);
    }

    /** @param array<string, mixed> $values
     *  @return array<string, mixed>
     */
    private function applyVehicleCatalogue(array $values, ?Vehicle $vehicle = null): array
    {
        if (isset($values['model_id'])) {
            $model = VehicleModel::query()->where('active', true)->whereHas('manufacturer', fn (Builder $query) => $query->where('active', true))->with('manufacturer')->findOrFail($values['model_id']);
            abort_if(isset($values['manufacturer_id']) && (int) $values['manufacturer_id'] !== (int) $model->manufacturer_id, 422, 'The selected vehicle model does not belong to the selected manufacturer.');
            $values['manufacturer_id'] = $model->manufacturer_id;
            $values['manufacturer'] = $model->manufacturer->name;
            $values['model'] = $model->name;
        } elseif (isset($values['manufacturer_id'])) {
            $manufacturer = VehicleManufacturer::query()->where('active', true)->findOrFail($values['manufacturer_id']);
            $values['manufacturer'] = $manufacturer->name;
            if ($vehicle && (int) $vehicle->manufacturer_id !== (int) $manufacturer->id) {
                $values['model_id'] = null;
            }
        } elseif (array_key_exists('model_id', $values) && $values['model_id'] === null) {
            $values['manufacturer_id'] = null;
        }

        if (isset($values['category_id'])) {
            $cat = DB::table('vehicle_categories')->where('active', true)->find($values['category_id']);
            abort_unless($cat, 422, 'The selected vehicle category is invalid or inactive.');
            $values['category'] = $cat->name;
        } elseif (array_key_exists('category_id', $values) && $values['category_id'] === null) {
            $values['category'] = null;
        }

        return $values;
    }

    private function ensureRegistrationIsAvailable(int $organisationId, string $registrationNumber, ?int $exceptVehicleId = null): void
    {
        $exists = Vehicle::query()
            ->where('organisation_id', $organisationId)
            ->where('registration_number', $registrationNumber)
            ->when($exceptVehicleId, fn (Builder $query, int $id) => $query->where('id', '<>', $id))
            ->exists();

        abort_if($exists, 409, 'This vehicle registration is already in use.');
    }

    /** @param array<string, mixed> $metadata */
    private function recordAudit(Request $request, Vehicle $vehicle, string $event, array $metadata): void
    {
        DB::table('audit_events')->insert([
            'organisation_id' => $vehicle->organisation_id,
            'agency_id' => $vehicle->agency_id,
            'actor_id' => $request->user()?->getAuthIdentifier(),
            'event' => $event,
            'subject_type' => Vehicle::class,
            'subject_id' => $vehicle->getKey(),
            'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
