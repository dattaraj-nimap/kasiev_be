<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVehicleQuotationRequest;
use App\Http\Resources\VehicleQuotationResource;
use App\Models\Agency;
use App\Models\Organisation;
use App\Models\Vehicle;
use App\Models\VehicleQuotation;
use App\Support\CommercialPdfDocument;
use App\Support\SimplePdfDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminVehicleQuotationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'agency_id' => ['sometimes', 'integer'],
            'region' => ['sometimes', 'string', 'max:120'],
            'agency_name' => ['sometimes', 'string', 'max:180'],
            'search' => ['sometimes', 'string', 'max:180'],
            'status' => ['sometimes', 'in:draft,sent,approved,rejected,cancelled'],
            'date_from' => ['sometimes', 'date_format:Y-m-d'],
            'date_to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return VehicleQuotationResource::collection(
            VehicleQuotation::query()
                ->where('organisation_id', $this->organisation()->getKey())
                ->with(['agency:id,name,region_id', 'agency.region:id,name', 'items.agencyAssignments.vehicle', 'salesOrder'])
                ->when(isset($filters['agency_id']), fn (Builder $query) => $query->where('agency_id', $filters['agency_id']))
                ->when($filters['region'] ?? null, fn (Builder $query, string $region) => $query->whereHas('agency.region', fn (Builder $regionQuery) => $regionQuery->where('name', $region)))
                ->when($filters['agency_name'] ?? null, fn (Builder $query, string $name) => $query->whereHas('agency', fn (Builder $agencyQuery) => $agencyQuery->where('name', 'like', "%{$name}%")))
                ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('quote_number', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('contract_reference', 'like', "%{$search}%");
                }))
                ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
                ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('contract_start_date', '>=', $date))
                ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('contract_start_date', '<=', $date))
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
            }
            abort_unless($stockQuery->count() >= $requestedQuantity, 409, 'There is not enough available stock for '.$item['model'].'.');
        }

        $subtotalCents = collect($values['items'])->sum(fn (array $item): int => (int) round((float) $item['unit_price'] * 100) * (int) $item['quantity']);
        $discountCents = (int) round((float) ($values['discount_amount'] ?? 0) * 100);
        abort_if($discountCents > $subtotalCents, 422, 'Discount cannot exceed the vehicle subtotal.');
        $taxRate = (float) ($values['tax_rate'] ?? 0);
        $taxCents = (int) round(($subtotalCents - $discountCents) * $taxRate / 100);

        $attachment = $values['attachment'] ?? null;
        unset($values['attachment']);
        $attachmentPath = $attachment?->store('vehicle-quotation-documents', 'local');
        $quotation = DB::transaction(function () use ($request, $organisation, $agency, $values, $subtotalCents, $discountCents, $taxRate, $taxCents, $attachment, $attachmentPath): VehicleQuotation {
            $quotation = VehicleQuotation::query()->create([
                'organisation_id' => $organisation->getKey(),
                'agency_id' => $agency->getKey(),
                'created_by_user_id' => $request->user()->getAuthIdentifier(),
                'quote_number' => $values['quote_number'],
                'name' => $values['name'],
                'contract_reference' => $values['contract_reference'],
                'currency' => $values['currency'] ?? 'TZS',
                'contract_start_date' => $values['contract_start_date'],
                'contract_end_date' => $values['contract_end_date'] ?? null,
                'valid_until' => $values['valid_until'] ?? null,
                'validity' => $values['validity'] ?? null,
                'subtotal' => $subtotalCents / 100,
                'discount_amount' => $discountCents / 100,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxCents / 100,
                'total_amount' => ($subtotalCents - $discountCents + $taxCents) / 100,
                'notes' => $values['notes'] ?? null,
                'terms' => $values['terms'] ?? [],
                'attachment_path' => $attachmentPath,
                'attachment_name' => $attachment?->getClientOriginalName(),
                'status' => 'draft',
            ]);

            foreach ($values['items'] as $item) {
                $quotation->items()->create([
                    'manufacturer' => $item['manufacturer'] ?? null,
                    'name' => $item['name'] ?? null,
                    'model' => $item['model'],
                    'vin' => $item['vin'] ?? null,
                    'quantity' => (int) ($item['quantity'] ?? 1),
                    'unit_price' => $item['unit_price'],
                ]);
            }

            $this->recordAudit($request, $quotation, 'vehicle_quotation.created', [
                'vehicle_count' => collect($values['items'])->sum(fn (array $item): int => (int) ($item['quantity'] ?? 1)),
            ]);

            return $quotation;
        });

        return response()->json([
            'message' => 'Vehicle quotation created as a draft.',
            'data' => new VehicleQuotationResource($quotation->load(['agency:id,name,region_id', 'agency.region:id,name', 'items.agencyAssignments.vehicle'])),
        ], 201);
    }

    public function update(StoreVehicleQuotationRequest $request, VehicleQuotation $quotation): VehicleQuotationResource
    {
        abort_unless($quotation->organisation_id === $this->organisation()->getKey(), 404);
        abort_unless($quotation->status === 'draft', 409, 'Only draft quotations can be edited.');
        $values = $request->validated();
        $agency = Agency::query()->where('organisation_id', $quotation->organisation_id)->where('status', 'active')->findOrFail($values['agency_id']);
        $duplicateNumber = VehicleQuotation::query()->where('organisation_id', $quotation->organisation_id)
            ->where('quote_number', $values['quote_number'])->whereKeyNot($quotation->getKey())->exists();
        abort_if($duplicateNumber, 409, 'This quotation number is already in use.');
        $subtotalCents = collect($values['items'])->sum(fn (array $item): int => (int) round((float) $item['unit_price'] * 100) * (int) $item['quantity']);
        $discountCents = (int) round((float) ($values['discount_amount'] ?? 0) * 100);
        abort_if($discountCents > $subtotalCents, 422, 'Discount cannot exceed the vehicle subtotal.');
        $taxRate = (float) ($values['tax_rate'] ?? 0);
        $taxCents = (int) round(($subtotalCents - $discountCents) * $taxRate / 100);
        $attachment = $values['attachment'] ?? null;
        unset($values['attachment']);

        DB::transaction(function () use ($request, $quotation, $agency, $values, $subtotalCents, $discountCents, $taxRate, $taxCents, $attachment): void {
            $updates = [
                'agency_id' => $agency->getKey(), 'name' => $values['name'], 'quote_number' => $values['quote_number'],
                'contract_reference' => $values['contract_reference'], 'contract_start_date' => $values['contract_start_date'],
                'contract_end_date' => $values['contract_end_date'] ?? null, 'valid_until' => $values['valid_until'] ?? null,
                'validity' => $values['validity'] ?? null, 'currency' => $values['currency'] ?? 'TZS',
                'subtotal' => $subtotalCents / 100, 'discount_amount' => $discountCents / 100,
                'tax_rate' => $taxRate, 'tax_amount' => $taxCents / 100,
                'total_amount' => ($subtotalCents - $discountCents + $taxCents) / 100,
                'notes' => $values['notes'] ?? null, 'terms' => $values['terms'] ?? [],
            ];
            if ($attachment) {
                if ($quotation->attachment_path) {
                    Storage::disk('local')->delete($quotation->attachment_path);
                }
                $updates['attachment_path'] = $attachment->store('vehicle-quotation-documents', 'local');
                $updates['attachment_name'] = $attachment->getClientOriginalName();
            }
            $quotation->update($updates);
            $quotation->items()->delete();
            foreach ($values['items'] as $item) {
                $quotation->items()->create([
                    'manufacturer' => $item['manufacturer'] ?? null, 'name' => $item['name'] ?? null,
                    'model' => $item['model'], 'vin' => $item['vin'] ?? null, 'quantity' => (int) ($item['quantity'] ?? 1), 'unit_price' => $item['unit_price'],
                ]);
            }
            $this->recordAudit($request, $quotation, 'vehicle_quotation.updated', ['updated_fields' => array_keys($values)]);
        });

        return new VehicleQuotationResource($quotation->refresh()->load(['agency:id,name,region_id', 'agency.region:id,name', 'items.agencyAssignments.vehicle', 'salesOrder']));
    }

    public function attachment(VehicleQuotation $quotation): StreamedResponse
    {
        abort_unless($quotation->organisation_id === $this->organisation()->getKey(), 404);
        abort_unless($quotation->attachment_path, 404);

        return Storage::disk('local')->download($quotation->attachment_path, $quotation->attachment_name ?? 'quotation-document');
    }

    public function pdf(VehicleQuotation $quotation): Response
    {
        $organisation = $this->organisation();
        abort_unless($quotation->organisation_id === $organisation->getKey(), 404);
        $quotation->load(['agency:id,name,region_id', 'agency.region:id,name', 'items']);

        $items = $quotation->items->map(fn ($item): array => [
            'name' => (string) ($item->name ?: $item->model),
            'model' => (string) $item->model,
            'quantity' => (int) $item->quantity,
            'unit_price' => (float) $item->unit_price,
            'line_total' => (float) $item->unit_price * (int) $item->quantity,
        ])->values()->all();

        $fallback = [
            'Vehicle quotation', 'Quotation: '.$quotation->quote_number, 'Name: '.($quotation->name ?? ''),
            'Agent: '.($quotation->agency?->name ?? ''), 'Contract: '.$quotation->contract_reference,
            'Start: '.$quotation->contract_start_date?->toDateString(), 'End: '.$quotation->contract_end_date?->toDateString(),
            'Valid until: '.$quotation->valid_until?->toDateString(), 'Status: '.$quotation->status, '',
            'Total: TZS '.$quotation->total_amount,
        ];

        return CommercialPdfDocument::download([
            'filename' => 'quotation-'.$quotation->getKey().'.pdf',
            'doc_title' => 'QUOTATION',
            'doc_number' => (string) $quotation->quote_number,
            'status' => (string) $quotation->status,
            'org_name' => $organisation->name ?? 'ENERSCI Ltd',
            'org_sub' => ($organisation->timezone ? 'Tanzania · ' : '') . ($organisation->currency ?: 'TZS'),
            'meta_left' => [
                ['To', (string) ($quotation->agency?->name ?? '-')],
                ['Region', (string) ($quotation->agency?->region?->name ?? '-')],
                ['Contract Ref', (string) ($quotation->contract_reference ?? '-')],
                ['Contract Term', CommercialPdfDocument::formatDate($quotation->contract_start_date) . ' to ' . CommercialPdfDocument::formatDate($quotation->contract_end_date)],
            ],
            'meta_right' => [
                ['Quotation', (string) $quotation->quote_number],
                ['Title', (string) ($quotation->name ?? '-')],
                ['Date', CommercialPdfDocument::formatDate($quotation->created_at)],
                ['Valid Until', CommercialPdfDocument::formatDate($quotation->valid_until)],
            ],
            'items' => $items,
            'subtotal' => (float) $quotation->subtotal,
            'discount_amount' => (float) $quotation->discount_amount,
            'tax_rate' => (float) $quotation->tax_rate,
            'tax_amount' => (float) $quotation->tax_amount,
            'total_amount' => (float) $quotation->total_amount,
            'notes' => $quotation->notes,
            'terms' => is_array($quotation->terms) ? $quotation->terms : [],
            'fallback_lines' => $fallback,
        ]);
    }

    public function show(VehicleQuotation $quotation): VehicleQuotationResource
    {
        $this->ensureQuotationBelongsToOrganisation($quotation);

        return new VehicleQuotationResource($quotation->load(['agency:id,name,region_id', 'agency.region:id,name', 'items.agencyAssignments.vehicle', 'salesOrder']));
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
            'data' => new VehicleQuotationResource($quotation->load(['agency:id,name,region_id', 'agency.region:id,name', 'items.agencyAssignments.vehicle'])),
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
            'data' => new VehicleQuotationResource($quotation->load(['agency:id,name,region_id', 'agency.region:id,name', 'items.agencyAssignments.vehicle'])),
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
