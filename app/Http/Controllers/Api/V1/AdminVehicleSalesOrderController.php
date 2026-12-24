<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVehicleSalesOrderRequest;
use App\Http\Resources\VehicleSalesOrderResource;
use App\Models\Organisation;
use App\Models\VehicleQuotation;
use App\Models\VehicleSalesOrder;
use App\Support\CommercialPdfDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminVehicleSalesOrderController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'agency_id' => ['sometimes', 'integer'],
            'status' => ['sometimes', 'in:confirmed,completed,cancelled'],
            'search' => ['sometimes', 'string', 'max:180'],
            'region' => ['sometimes', 'string', 'max:120'],
            'agency_name' => ['sometimes', 'string', 'max:180'],
            'date_from' => ['sometimes', 'date_format:Y-m-d'],
            'date_to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $organisationId = Organisation::query()->value('id');

        return VehicleSalesOrderResource::collection(
            VehicleSalesOrder::query()
                ->where('organisation_id', $organisationId)
                ->with(['agency:id,name,region_id', 'agency.region:id,name', 'quotation.items.agencyAssignments.vehicle', 'items'])
                ->when(isset($filters['agency_id']), fn (Builder $query) => $query->where('agency_id', $filters['agency_id']))
                ->when($filters['region'] ?? null, fn (Builder $query, string $region) => $query->whereHas('agency.region', fn (Builder $regionQuery) => $regionQuery->where('name', $region)))
                ->when($filters['agency_name'] ?? null, fn (Builder $query, string $name) => $query->whereHas('agency', fn (Builder $agencyQuery) => $agencyQuery->where('name', 'like', "%{$name}%")))
                ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
                ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('order_number', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%");
                }))
                ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('order_date', '>=', $date))
                ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('order_date', '<=', $date))
                ->latest('id')
                ->paginate($filters['per_page'] ?? 15)
                ->withQueryString(),
        );
    }

    public function show(VehicleSalesOrder $salesOrder): VehicleSalesOrderResource
    {
        abort_unless($salesOrder->organisation_id === Organisation::query()->value('id'), 404);

        return new VehicleSalesOrderResource($salesOrder->load(['agency:id,name,region_id', 'agency.region:id,name', 'quotation.items.agencyAssignments.vehicle', 'items']));
    }

    public function store(StoreVehicleSalesOrderRequest $request): JsonResponse
    {
        return $this->save($request, null);
    }

    public function update(StoreVehicleSalesOrderRequest $request, VehicleSalesOrder $salesOrder): JsonResponse
    {
        abort_unless($salesOrder->organisation_id === Organisation::query()->value('id'), 404);
        abort_unless($salesOrder->status === 'confirmed', 409, 'Only confirmed sales orders can be edited.');

        return $this->save($request, $salesOrder);
    }

    public function attachment(VehicleSalesOrder $salesOrder): StreamedResponse
    {
        abort_unless($salesOrder->organisation_id === Organisation::query()->value('id'), 404);
        abort_unless($salesOrder->attachment_path, 404);

        return Storage::disk('local')->download($salesOrder->attachment_path, $salesOrder->attachment_name ?? 'sales-order-document');
    }

    public function pdf(VehicleSalesOrder $salesOrder): Response
    {
        $organisation = Organisation::query()->first();
        abort_unless($salesOrder->organisation_id === $organisation?->getKey(), 404);
        $salesOrder->load(['agency:id,name,region_id', 'agency.region:id,name', 'quotation:id,quote_number', 'items']);

        $items = $salesOrder->items->map(fn ($item): array => [
            'name' => (string) ($item->name ?: $item->model),
            'model' => (string) $item->model,
            'category' => (string) ($item->category ?? '-'),
            'vin' => (string) ($item->vin ?? '-'),
            'registration_number' => (string) ($item->registration_number ?? '-'),
            'color' => (string) ($item->color ?? '-'),
            'battery_serial' => (string) ($item->battery_serial ?? '-'),
            'quantity' => (int) $item->quantity,
            'unit_price' => (float) $item->unit_price,
            'line_total' => (float) $item->unit_price * (int) $item->quantity,
        ])->values()->all();

        $subtotal = collect($items)->sum('line_total');

        $fallback = [
            'Vehicle sales order', 'Order: '.$salesOrder->order_number, 'Name: '.($salesOrder->name ?? ''),
            'Agent: '.($salesOrder->agency?->name ?? ''), 'Contract: '.($salesOrder->contract_reference ?? ''),
            'Order date: '.$salesOrder->order_date?->toDateString(), 'Delivery date: '.$salesOrder->delivery_date?->toDateString(),
            'Status: '.$salesOrder->status, '', 'Total: TZS '.$salesOrder->total_amount,
        ];

        return CommercialPdfDocument::download([
            'filename' => 'sales-order-'.$salesOrder->getKey().'.pdf',
            'doc_title' => 'SALES ORDER',
            'show_specs' => true,
            'doc_number' => (string) $salesOrder->order_number,
            'status' => (string) $salesOrder->status,
            'org_name' => $organisation->name ?? 'ENERSCI Ltd',
            'org_sub' => 'Tanzania · '.($organisation->currency ?: 'TZS'),
            'meta_left' => [
                ['To', (string) ($salesOrder->agency?->name ?? '-')],
                ['Region', (string) ($salesOrder->agency?->region?->name ?? '-')],
                ['Quotation Ref', (string) ($salesOrder->quotation?->quote_number ?? '-')],
                ['Contract Ref', (string) ($salesOrder->contract_reference ?? '-')],
            ],
            'meta_right' => [
                ['Sales Order ', (string) $salesOrder->order_number],
                ['Title', (string) ($salesOrder->name ?? '-')],
                ['Order Date', CommercialPdfDocument::formatDate($salesOrder->order_date)],
                ['Delivery Date', CommercialPdfDocument::formatDate($salesOrder->delivery_date)],
            ],
            'items' => $items,
            'subtotal' => (float) $subtotal,
            'discount_amount' => (float) $salesOrder->discount_amount,
            'tax_rate' => (float) $salesOrder->tax_rate,
            'tax_amount' => (float) $salesOrder->tax_amount,
            'total_amount' => (float) $salesOrder->total_amount,
            'notes' => $salesOrder->notes,
            'terms' => is_array($salesOrder->terms) ? $salesOrder->terms : [],
            'fallback_lines' => $fallback,
        ]);
    }

    private function save(StoreVehicleSalesOrderRequest $request, ?VehicleSalesOrder $salesOrder): JsonResponse
    {
        $values = $request->validated();
        $organisationId = Organisation::query()->value('id');
        $quotation = VehicleQuotation::query()->where('organisation_id', $organisationId)->findOrFail($values['vehicle_quotation_id']);
        abort_unless($quotation->status === 'approved', 409, 'Only approved quotations can be used for a sales order.');
        $existing = $salesOrder ?? VehicleSalesOrder::query()->where('vehicle_quotation_id', $quotation->getKey())->first();
        if ($existing) {
            abort_unless($existing->vehicle_quotation_id === $quotation->getKey(), 409, 'A sales order cannot be moved to another quotation.');
        }
        $duplicateNumber = VehicleSalesOrder::query()->where('organisation_id', $organisationId)
            ->where('order_number', $values['order_number'])->when($existing, fn (Builder $query) => $query->whereKeyNot($existing->getKey()))->exists();
        abort_if($duplicateNumber, 409, 'This sales order number is already in use.');
        $subtotalCents = collect($values['items'])->sum(fn (array $item): int => (int) round((float) $item['unit_price'] * 100) * (int) ($item['quantity'] ?? 1));
        $discountCents = (int) round((float) ($values['discount_amount'] ?? 0) * 100);
        abort_if($discountCents > $subtotalCents, 422, 'Discount cannot exceed the vehicle subtotal.');
        $taxRate = (float) ($values['tax_rate'] ?? 0);
        $taxCents = (int) round(($subtotalCents - $discountCents) * $taxRate / 100);
        $attachment = $values['attachment'] ?? null;
        unset($values['attachment']);

        $saved = DB::transaction(function () use ($request, $values, $quotation, $existing, $organisationId, $subtotalCents, $discountCents, $taxRate, $taxCents, $attachment): VehicleSalesOrder {
            $attributes = [
                'organisation_id' => $organisationId, 'agency_id' => $quotation->agency_id,
                'vehicle_quotation_id' => $quotation->getKey(), 'order_number' => $values['order_number'],
                'name' => $values['name'], 'contract_reference' => $values['contract_reference'],
                'order_date' => $values['order_date'], 'delivery_date' => $values['delivery_date'],
                'currency' => $quotation->currency, 'total_amount' => ($subtotalCents - $discountCents + $taxCents) / 100,
                'discount_amount' => $discountCents / 100, 'tax_rate' => $taxRate, 'tax_amount' => $taxCents / 100,
                'notes' => $values['notes'] ?? null, 'terms' => $values['terms'] ?? [],
                'initiated_at' => $existing?->initiated_at ?? now(),
                'completed_at' => $existing?->completed_at ?? now(),
                'status' => $existing?->status ?? 'confirmed',
            ];
            if ($attachment) {
                if ($existing?->attachment_path) {
                    Storage::disk('local')->delete($existing->attachment_path);
                }
                $attributes['attachment_path'] = $attachment->store('vehicle-sales-order-documents', 'local');
                $attributes['attachment_name'] = $attachment->getClientOriginalName();
            }
            $savedOrder = $existing ?? new VehicleSalesOrder(['initiated_by_user_id' => $request->user()->getAuthIdentifier()]);
            $savedOrder->fill($attributes)->save();
            $savedOrder->items()->delete();
            foreach ($values['items'] as $item) {
                $savedOrder->items()->create([
                    'name' => $item['name'],
                    'model' => $item['model'],
                    'category' => $item['category'] ?? null,
                    'vin' => $item['vin'] ?? null,
                    'registration_number' => $item['registration_number'] ?? null,
                    'color' => $item['color'] ?? null,
                    'battery_serial' => $item['battery_serial'] ?? null,
                    'quantity' => (int) ($item['quantity'] ?? 1),
                    'unit_price' => $item['unit_price'],
                ]);
            }

            return $savedOrder;
        });

        $statusCode = $existing ? 200 : 201;

        return response()->json([
            'message' => $existing ? 'Sales order updated.' : 'Sales order created.',
            'data' => new VehicleSalesOrderResource($saved->load(['agency:id,name,region_id', 'agency.region:id,name', 'quotation.items.agencyAssignments.vehicle', 'items'])),
        ], $statusCode);
    }

    public function complete(VehicleSalesOrder $salesOrder): JsonResponse
    {
        abort_unless($salesOrder->organisation_id === Organisation::query()->value('id'), 404);
        abort_unless($salesOrder->status === 'confirmed', 409, 'Only confirmed sales orders can be marked completed.');

        $salesOrder->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return response()->json([
            'message' => 'Sales order marked as completed.',
            'data' => new VehicleSalesOrderResource($salesOrder->refresh()->load(['agency:id,name,region_id', 'agency.region:id,name', 'quotation.items.agencyAssignments.vehicle', 'items'])),
        ]);
    }

    public function cancel(Request $request, VehicleSalesOrder $salesOrder): JsonResponse
    {
        abort_unless($salesOrder->organisation_id === Organisation::query()->value('id'), 404);
        abort_unless($salesOrder->status === 'confirmed', 409, 'Only confirmed sales orders can be cancelled.');
        abort_if($salesOrder->invoices()->exists(), 409, 'A sales order with an invoice cannot be cancelled.');

        $validated = $request->validate(['note' => ['nullable', 'string', 'max:700']]);
        $note = trim((string) ($validated['note'] ?? ''));

        $salesOrder->update([
            'status' => 'cancelled',
            'notes' => $note !== '' ? trim(($salesOrder->notes ? $salesOrder->notes."\n" : '').'Cancelled: '.$note) : $salesOrder->notes,
        ]);

        return response()->json([
            'message' => 'Sales order cancelled.',
            'data' => new VehicleSalesOrderResource($salesOrder->refresh()->load(['agency:id,name,region_id', 'agency.region:id,name', 'quotation.items.agencyAssignments.vehicle', 'items'])),
        ]);
    }
}
