<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVehicleRequest;
use App\Http\Requests\UpdateVehicleRequest;
use App\Http\Resources\VehicleResource;
use App\Models\Organisation;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AdminVehicleController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:180'],
            'status' => ['sometimes', 'in:available,assigned,maintenance,retired,reserved'],
            'agency_id' => ['sometimes', 'integer'],
            'unassigned' => ['sometimes', 'boolean', 'prohibited_with:agency_id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $organisation = $this->organisation();

        $vehicles = Vehicle::query()
            ->where('organisation_id', $organisation->getKey())
            ->with(['agency:id,name', 'activeLease.driver.user:id,name', 'currentAgencyAssignment'])
            ->when(isset($filters['agency_id']), fn (Builder $query) => $query->where('agency_id', $filters['agency_id']))
            ->when($filters['unassigned'] ?? false, fn (Builder $query) => $query->whereNull('agency_id'))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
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
        $this->ensureRegistrationIsAvailable($organisation->getKey(), $values['registration_number']);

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
            'data' => new VehicleResource($vehicle->load(['agency:id,name', 'currentAgencyAssignment', 'agencyAssignments.agency:id,name'])),
        ], 201);
    }

    public function show(Request $request, Vehicle $vehicle): VehicleResource
    {
        $this->ensureVehicleBelongsToOrganisation($vehicle);

        return new VehicleResource($vehicle->load([
            'agency:id,name',
            'activeLease.driver.user:id,name',
            'currentAgencyAssignment',
            'agencyAssignments.agency:id,name',
        ]));
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): VehicleResource
    {
        $this->ensureVehicleBelongsToOrganisation($vehicle);
        $values = $request->validated();
        abort_if($values === [], 422, 'Provide at least one vehicle field to update.');

        if (isset($values['registration_number']) && $values['registration_number'] !== $vehicle->registration_number) {
            $this->ensureRegistrationIsAvailable($vehicle->organisation_id, $values['registration_number'], $vehicle->getKey());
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
                'currentAgencyAssignment',
                'agencyAssignments.agency:id,name',
            ])),
        ]);
    }

    private function organisation(): Organisation
    {
        return Organisation::query()->firstOrFail();
    }

    private function ensureVehicleBelongsToOrganisation(Vehicle $vehicle): void
    {
        abort_unless($vehicle->organisation_id === Organisation::query()->value('id'), 404);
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
