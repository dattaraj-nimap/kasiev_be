<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\DecideVehicleQuotationRequest;
use App\Http\Resources\VehicleQuotationResource;
use App\Models\Agency;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAgencyAssignment;
use App\Models\VehicleQuotation;
use App\Models\VehicleSalesOrder;
use App\Services\NotificationDispatcher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class AgencyVehicleQuotationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $agency = $this->currentAgency($request);
        $filters = $request->validate([
            'status' => ['sometimes', 'in:sent,approved,rejected'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return VehicleQuotationResource::collection(
            VehicleQuotation::query()
                ->where('organisation_id', $agency->organisation_id)
                ->where('agency_id', $agency->getKey())
                ->whereIn('status', ['sent', 'approved', 'rejected'])
                ->with(['agency:id,name', 'items.agencyAssignments.vehicle', 'salesOrder'])
                ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
                ->latest('id')
                ->paginate($filters['per_page'] ?? 15)
                ->withQueryString(),
        );
    }

    public function show(Request $request, VehicleQuotation $quotation): VehicleQuotationResource
    {
        $agency = $this->currentAgency($request);
        abort_unless($quotation->agency_id === $agency->getKey(), 404);
        abort_unless(in_array($quotation->status, ['sent', 'approved', 'rejected'], true), 404);

        return new VehicleQuotationResource($quotation->load(['agency:id,name', 'items.agencyAssignments.vehicle', 'salesOrder']));
    }

    public function approve(DecideVehicleQuotationRequest $request, VehicleQuotation $quotation): JsonResponse
    {
        $agency = $this->currentAgency($request);
        abort_unless($quotation->agency_id === $agency->getKey(), 404);

        $quotation = DB::transaction(function () use ($request, $agency, $quotation): VehicleQuotation {
            $lockedQuotation = VehicleQuotation::query()->whereKey($quotation->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedQuotation->status === 'sent', 409, 'Only sent quotations can be approved.');
            abort_unless($lockedQuotation->valid_until === null || $lockedQuotation->valid_until->greaterThanOrEqualTo(today('Africa/Dar_es_Salaam')), 409, 'This quotation has expired. Ask the Superadmin to send a new quotation.');

            $items = $lockedQuotation->items()->orderBy('id')->get();
            $vehicles = Vehicle::query()
                ->where('organisation_id', $agency->organisation_id)
                ->where('reserved_for_quotation_id', $lockedQuotation->getKey())
                ->whereIn('reserved_for_quotation_item_id', $items->modelKeys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            abort_unless($vehicles->count() === $items->sum('quantity'), 409, 'The quotation no longer holds all of its vehicles.');
            foreach ($items as $item) {
                abort_unless(
                    $vehicles->where('reserved_for_quotation_item_id', $item->getKey())->count() === $item->quantity,
                    409,
                    'The quotation no longer holds enough '.$item->model.' vehicles.',
                );
            }

            $salesOrder = VehicleSalesOrder::query()->create([
                'organisation_id' => $agency->organisation_id,
                'agency_id' => $agency->getKey(),
                'vehicle_quotation_id' => $lockedQuotation->getKey(),
                'initiated_by_user_id' => $request->user()->getAuthIdentifier(),
                'completed_by_user_id' => $request->user()->getAuthIdentifier(),
                'order_number' => 'SO-'.str_pad((string) $lockedQuotation->getKey(), 8, '0', STR_PAD_LEFT),
                'name' => $lockedQuotation->name ? str_replace('Quote', 'Order', $lockedQuotation->name) : null,
                'contract_reference' => $lockedQuotation->contract_reference,
                'order_date' => today('Africa/Dar_es_Salaam'),
                'currency' => $lockedQuotation->currency,
                'total_amount' => $lockedQuotation->total_amount,
                'status' => 'completed',
                'initiated_at' => now(),
                'completed_at' => now(),
            ]);

            foreach ($items as $item) {
                $salesOrder->items()->create([
                    'name' => $item->name ?: $item->model,
                    'model' => $item->model,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                ]);
            }

            foreach ($items as $item) {
                foreach ($vehicles->where('reserved_for_quotation_item_id', $item->getKey()) as $vehicle) {
                    abort_unless($vehicle->agency_id === null && $vehicle->status === 'reserved', 409, 'A reserved vehicle is no longer available for transfer.');
                    VehicleAgencyAssignment::query()->create([
                        'vehicle_id' => $vehicle->getKey(),
                        'agency_id' => $agency->getKey(),
                        'vehicle_sales_order_id' => $salesOrder->getKey(),
                        'vehicle_quotation_item_id' => $item->getKey(),
                        'assigned_by_user_id' => $request->user()->getAuthIdentifier(),
                        'contract_reference' => $lockedQuotation->contract_reference,
                        'contract_start_date' => $lockedQuotation->contract_start_date,
                        'contract_end_date' => $lockedQuotation->contract_end_date,
                        'notes' => $lockedQuotation->notes,
                        'status' => 'active',
                        'assigned_at' => now(),
                    ]);
                    $vehicle->update([
                        'agency_id' => $agency->getKey(),
                        'status' => 'available',
                        'reserved_for_quotation_id' => null,
                        'reserved_for_quotation_item_id' => null,
                    ]);
                }
            }

            $lockedQuotation->update([
                'status' => 'approved',
                'decided_by_user_id' => $request->user()->getAuthIdentifier(),
                'decided_at' => now(),
                'decision_note' => $request->validated('decision_note'),
            ]);
            $this->recordAudit($request, $lockedQuotation, 'vehicle_quotation.approved_and_transferred', [
                'sales_order_id' => $salesOrder->getKey(),
                'vehicle_ids' => $vehicles->modelKeys(),
            ]);

            return $lockedQuotation;
        });

        $quotation->loadMissing('agency:id,name');
        NotificationDispatcher::send('quotation_decided', (int) $quotation->organisation_id, [
            'quotation_number' => $quotation->quotation_number ?: ('QTN-' . $quotation->id),
            'agency_name' => $quotation->agency?->name ?? 'Agency',
            'decision' => 'approved',
            'decision_note' => (string) ($request->validated('decision_note') ?? ''),
        ], [
            'agency_id' => $quotation->agency_id,
        ]);

        return response()->json([
            'message' => 'Quotation approved. A sales order was created and the vehicles were transferred to your agency inventory.',
            'data' => new VehicleQuotationResource($quotation->load(['agency:id,name', 'items.agencyAssignments.vehicle', 'salesOrder'])),
        ]);
    }

    public function reject(DecideVehicleQuotationRequest $request, VehicleQuotation $quotation): JsonResponse
    {
        $agency = $this->currentAgency($request);
        abort_unless($quotation->agency_id === $agency->getKey(), 404);
        $decisionNote = trim((string) $request->validated('decision_note'));
        abort_if($decisionNote === '', 422, 'A reason is required when rejecting a quotation.');

        $quotation = DB::transaction(function () use ($request, $quotation, $decisionNote): VehicleQuotation {
            $lockedQuotation = VehicleQuotation::query()->whereKey($quotation->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedQuotation->status === 'sent', 409, 'Only sent quotations can be rejected.');

            Vehicle::query()
                ->where('reserved_for_quotation_id', $lockedQuotation->getKey())
                ->whereNull('agency_id')
                ->lockForUpdate()
                ->get()
                ->each(fn (Vehicle $vehicle) => $vehicle->update([
                    'status' => 'available',
                    'reserved_for_quotation_id' => null,
                    'reserved_for_quotation_item_id' => null,
                ]));
            $lockedQuotation->update([
                'status' => 'rejected',
                'decided_by_user_id' => $request->user()->getAuthIdentifier(),
                'decided_at' => now(),
                'decision_note' => $decisionNote,
            ]);
            $this->recordAudit($request, $lockedQuotation, 'vehicle_quotation.rejected', ['decision_note' => $decisionNote]);

            return $lockedQuotation;
        });

        $quotation->loadMissing('agency:id,name');
        NotificationDispatcher::send('quotation_decided', (int) $quotation->organisation_id, [
            'quotation_number' => $quotation->quotation_number ?: ('QTN-' . $quotation->id),
            'agency_name' => $quotation->agency?->name ?? 'Agency',
            'decision' => 'rejected',
            'decision_note' => $decisionNote,
        ], [
            'agency_id' => $quotation->agency_id,
        ]);

        return response()->json([
            'message' => 'Quotation rejected and reserved vehicles released to inventory.',
            'data' => new VehicleQuotationResource($quotation->load(['agency:id,name', 'items.agencyAssignments.vehicle'])),
        ]);
    }

    private function currentAgency(Request $request): Agency
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $membership = $user->memberships()
            ->where('status', 'active')
            ->whereNotNull('agency_id')
            ->whereHas('roles.permissions', fn (Builder $query) => $query->where('code', 'manage_agency_users'))
            ->with('agency')
            ->first();
        abort_unless($membership?->agency instanceof Agency, 403, 'Only agency administrators can decide quotations.');
        abort_unless($membership->agency->status === 'active', 403, 'This agency is not active.');

        return $membership->agency;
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
