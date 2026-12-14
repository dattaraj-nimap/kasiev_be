<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVehicleQuotationRequest;
use App\Http\Resources\VehicleQuotationResource;
use App\Models\Agency;
use App\Models\Organisation;
use App\Models\Vehicle;
use App\Models\VehicleQuotation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AdminVehicleQuotationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'agency_id' => ['sometimes', 'integer'],
            'status' => ['sometimes', 'in:draft,sent,approved,rejected,cancelled'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return VehicleQuotationResource::collection(
            VehicleQuotation::query()
                ->where('organisation_id', $this->organisation()->getKey())
                ->with(['agency:id,name', 'items.agencyAssignments.vehicle', 'salesOrder'])
                ->when(isset($filters['agency_id']), fn (Builder $query) => $query->where('agency_id', $filters['agency_id']))
                ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
                ->latest('id')
                ->paginate($filters['per_page'] ?? 15)
                ->withQueryString(),
        );
    }

    public function store(StoreVehicleQuotationRequest $request): JsonResponse
    {
        $organisation = $this->organisation();
        $values = $request->validated();
        $agency = Agency::query()
            ->where('organisation_id', $organisation->getKey())
            ->where('status', 'active')
            ->findOrFail($values['agency_id']);
        abort_if(
            VehicleQuotation::query()
                ->where('organisation_id', $organisation->getKey())
                ->where('quote_number', $values['quote_number'])
                ->exists(),
            409,
            'This quotation number is already in use.',
        );
        $requestedStock = collect($values['items'])
            ->groupBy(fn (array $item): string => json_encode([
                $item['manufacturer'] ?? null,
                $item['model'],
            ], JSON_THROW_ON_ERROR));

        foreach ($requestedStock as $stockItems) {
            $item = $stockItems->first();
            $requestedQuantity = $stockItems->sum('quantity');
            $stockQuery = Vehicle::query()
                ->where('organisation_id', $organisation->getKey())
                ->where('model', $item['model'])
                ->whereNull('agency_id')
                ->whereNull('reserved_for_quotation_id')
                ->where('status', 'available');
            if (isset($item['manufacturer'])) {
                $stockQuery->where('manufacturer', $item['manufacturer']);
            } else {
                $stockQuery->whereNull('manufacturer');
            }
            abort_unless($stockQuery->count() >= $requestedQuantity, 409, 'There is not enough available stock for '.$item['model'].'.');
        }

        $subtotalCents = collect($values['items'])->sum(fn (array $item): int => (int) round((float) $item['unit_price'] * 100) * (int) $item['quantity']);
        $discountCents = (int) round((float) ($values['discount_amount'] ?? 0) * 100);
        abort_if($discountCents > $subtotalCents, 422, 'Discount cannot exceed the vehicle subtotal.');
        $taxRate = (float) ($values['tax_rate'] ?? 0);
        $taxCents = (int) round(($subtotalCents - $discountCents) * $taxRate / 100);

        $quotation = DB::transaction(function () use ($request, $organisation, $agency, $values, $subtotalCents, $discountCents, $taxRate, $taxCents): VehicleQuotation {
            $quotation = VehicleQuotation::query()->create([
                'organisation_id' => $organisation->getKey(),
                'agency_id' => $agency->getKey(),
                'created_by_user_id' => $request->user()->getAuthIdentifier(),
                'quote_number' => $values['quote_number'],
                'contract_reference' => $values['contract_reference'],
                'currency' => $values['currency'] ?? 'TZS',
                'contract_start_date' => $values['contract_start_date'],
                'contract_end_date' => $values['contract_end_date'] ?? null,
                'valid_until' => $values['valid_until'] ?? null,
                'subtotal' => $subtotalCents / 100,
                'discount_amount' => $discountCents / 100,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxCents / 100,
                'total_amount' => ($subtotalCents - $discountCents + $taxCents) / 100,
                'notes' => $values['notes'] ?? null,
                'status' => 'draft',
            ]);

            foreach ($values['items'] as $item) {
                $quotation->items()->create([
                    'manufacturer' => $item['manufacturer'] ?? null,
                    'model' => $item['model'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                ]);
            }

            $this->recordAudit($request, $quotation, 'vehicle_quotation.created', [
                'vehicle_count' => collect($values['items'])->sum('quantity'),
            ]);

            return $quotation;
        });

        return response()->json([
            'message' => 'Vehicle quotation created as a draft.',
            'data' => new VehicleQuotationResource($quotation->load(['agency:id,name', 'items.agencyAssignments.vehicle'])),
        ], 201);
    }

    public function show(VehicleQuotation $quotation): VehicleQuotationResource
    {
        $this->ensureQuotationBelongsToOrganisation($quotation);

        return new VehicleQuotationResource($quotation->load(['agency:id,name', 'items.agencyAssignments.vehicle', 'salesOrder']));
    }

    public function send(Request $request, VehicleQuotation $quotation): JsonResponse
    {
        $this->ensureQuotationBelongsToOrganisation($quotation);
        $quotation = DB::transaction(function () use ($request, $quotation): VehicleQuotation {
            $lockedQuotation = VehicleQuotation::query()->whereKey($quotation->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedQuotation->status === 'draft', 409, 'Only draft quotations can be sent.');
            abort_unless($lockedQuotation->valid_until === null || $lockedQuotation->valid_until->greaterThanOrEqualTo(today('Africa/Dar_es_Salaam')), 409, 'This quotation has expired.');
            abort_unless($lockedQuotation->agency()->where('status', 'active')->exists(), 409, 'The agency must be active before the quotation can be sent.');
            $items = $lockedQuotation->items()->orderBy('id')->get();
            $reservedCount = 0;
            foreach ($items as $item) {
                $stockQuery = Vehicle::query()
                    ->where('organisation_id', $lockedQuotation->organisation_id)
                    ->where('model', $item->model)
                    ->whereNull('agency_id')
                    ->whereNull('reserved_for_quotation_id')
                    ->where('status', 'available');
                if ($item->manufacturer !== null) {
                    $stockQuery->where('manufacturer', $item->manufacturer);
                } else {
                    $stockQuery->whereNull('manufacturer');
                }
                $vehicles = $stockQuery->orderBy('id')->limit($item->quantity)->lockForUpdate()->get();
                abort_unless($vehicles->count() === $item->quantity, 409, 'There is no longer enough available stock for '.$item->model.'.');

                foreach ($vehicles as $vehicle) {
                    $vehicle->update([
                        'status' => 'reserved',
                        'reserved_for_quotation_id' => $lockedQuotation->getKey(),
                        'reserved_for_quotation_item_id' => $item->getKey(),
                    ]);
                }
                $reservedCount += $vehicles->count();
            }
            $lockedQuotation->update(['status' => 'sent', 'sent_at' => now()]);
            $this->recordAudit($request, $lockedQuotation, 'vehicle_quotation.sent', ['vehicle_count' => $reservedCount]);

            return $lockedQuotation;
        });

        return response()->json([
            'message' => 'Quotation sent to the agency for approval.',
            'data' => new VehicleQuotationResource($quotation->load(['agency:id,name', 'items.agencyAssignments.vehicle'])),
        ]);
    }

    public function cancel(Request $request, VehicleQuotation $quotation): JsonResponse
    {
        $this->ensureQuotationBelongsToOrganisation($quotation);
        $quotation = DB::transaction(function () use ($request, $quotation): VehicleQuotation {
            $lockedQuotation = VehicleQuotation::query()->whereKey($quotation->getKey())->lockForUpdate()->firstOrFail();
            abort_unless(in_array($lockedQuotation->status, ['draft', 'sent'], true), 409, 'Only draft or sent quotations can be cancelled.');
            Vehicle::query()->where('reserved_for_quotation_id', $lockedQuotation->getKey())->lockForUpdate()->get()
                ->each(fn (Vehicle $vehicle) => $vehicle->update([
                    'status' => 'available',
                    'reserved_for_quotation_id' => null,
                    'reserved_for_quotation_item_id' => null,
                ]));
            $lockedQuotation->update(['status' => 'cancelled']);
            $this->recordAudit($request, $lockedQuotation, 'vehicle_quotation.cancelled', []);

            return $lockedQuotation;
        });

        return response()->json([
            'message' => 'Quotation cancelled and reserved vehicles released.',
            'data' => new VehicleQuotationResource($quotation->load(['agency:id,name', 'items.agencyAssignments.vehicle'])),
        ]);
    }

    private function organisation(): Organisation
    {
        return Organisation::query()->firstOrFail();
    }

    private function ensureQuotationBelongsToOrganisation(VehicleQuotation $quotation): void
    {
        abort_unless($quotation->organisation_id === $this->organisation()->getKey(), 404);
    }

    /** @param array<string, mixed> $metadata */
    private function recordAudit(Request $request, VehicleQuotation $quotation, string $event, array $metadata): void
    {
        DB::table('audit_events')->insert([
            'organisation_id' => $quotation->organisation_id,
            'agency_id' => $quotation->agency_id,
            'actor_id' => $request->user()?->getAuthIdentifier(),
            'event' => $event,
            'subject_type' => VehicleQuotation::class,
            'subject_id' => $quotation->getKey(),
            'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
