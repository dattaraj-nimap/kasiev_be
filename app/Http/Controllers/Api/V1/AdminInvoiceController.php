<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\Organisation;
use App\Models\VehicleSalesOrder;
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

class AdminInvoiceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:180'],
            'status' => ['sometimes', 'in:draft,issued,sent,overdue,paid,complete,cancelled'],
            'agency_id' => ['sometimes', 'integer'],
            'region' => ['sometimes', 'string', 'max:120'],
            'method' => ['sometimes', 'in:Bank Transfer,M-Pesa,Airtel Money,Mixx by Yas,Cash'],
            'sales_order_id' => ['sometimes', 'integer'],
            'date_from' => ['sometimes', 'date_format:Y-m-d'],
            'date_to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return InvoiceResource::collection(
            Invoice::query()->where('organisation_id', Organisation::query()->value('id'))
                ->with(['salesOrder.agency:id,name,region_id', 'salesOrder.agency.region:id,name', 'salesOrder.quotation:id,quote_number', 'items'])
                ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', match ($status) {
                    'sent' => 'issued', 'complete' => 'paid', default => $status
                }))
                ->when($filters['agency_id'] ?? null, fn (Builder $query, int $agencyId) => $query->where('agency_id', $agencyId))
                ->when($filters['region'] ?? null, fn (Builder $query, string $region) => $query->whereHas('salesOrder.agency.region', fn (Builder $regionQuery) => $regionQuery->where('name', $region)))
                ->when($filters['method'] ?? null, fn (Builder $query, string $method) => $query->where('method', $method))
                ->when($filters['sales_order_id'] ?? null, fn (Builder $query, int $salesOrderId) => $query->where('vehicle_sales_order_id', $salesOrderId))
                ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('invoice_date', '>=', $date))
                ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('invoice_date', '<=', $date))
                ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhereHas('salesOrder', fn (Builder $orderQuery) => $orderQuery->where('order_number', 'like', "%{$search}%"));
                }))
                ->latest('id')->paginate($filters['per_page'] ?? 15)->withQueryString(),
        );
    }

    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        return $this->save($request, null);
    }

    public function show(Invoice $invoice): InvoiceResource
    {
        abort_unless($invoice->organisation_id === Organisation::query()->value('id'), 404);

        return new InvoiceResource($invoice->load(['salesOrder.agency:id,name,region_id', 'salesOrder.agency.region:id,name', 'salesOrder.quotation:id,quote_number', 'items']));
    }

    public function update(StoreInvoiceRequest $request, Invoice $invoice): JsonResponse
    {
        abort_unless($invoice->organisation_id === Organisation::query()->value('id'), 404);
        abort_unless(in_array($invoice->status, ['draft', 'issued', 'overdue'], true), 409, 'Only unpaid invoices can be edited.');

        return $this->save($request, $invoice);
    }

    public function attachment(Invoice $invoice): StreamedResponse
    {
        abort_unless($invoice->organisation_id === Organisation::query()->value('id'), 404);
        abort_unless($invoice->attachment_path, 404);

        return Storage::disk('local')->download($invoice->attachment_path, $invoice->attachment_name ?? 'invoice-document');
    }

    public function pdf(Invoice $invoice): Response
    {
        $organisation = Organisation::query()->first();
        abort_unless($invoice->organisation_id === $organisation?->getKey(), 404);
        $invoice->load(['salesOrder.agency:id,name,region_id', 'salesOrder.agency.region:id,name', 'salesOrder.quotation:id,quote_number', 'items']);

        $items = $invoice->items->map(fn ($item): array => [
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

        $fallback = [
            'Invoice', 'Invoice number: '.$invoice->invoice_number, 'Name: '.$invoice->name,
            'Sales order: '.$invoice->salesOrder->order_number,
            'Agent: '.($invoice->salesOrder->agency?->name ?? ''), 'Status: '.$invoice->status,
            'Total: TZS '.$invoice->total_amount,
        ];

        return CommercialPdfDocument::download([
            'filename' => 'invoice-'.$invoice->getKey().'.pdf',
            'doc_title' => 'INVOICE',
            'show_specs' => true,
            'doc_number' => (string) $invoice->invoice_number,
            'status' => (string) $invoice->status,
            'org_name' => $organisation->name ?? 'ENERSCI Ltd',
            'org_sub' => 'Tanzania · ' . ($organisation->currency ?: 'TZS'),
            'meta_left' => [
                ['Bill To', (string) ($invoice->salesOrder->agency?->name ?? '-')],
                ['Region', (string) ($invoice->salesOrder->agency?->region?->name ?? '-')],
                ['Sales Order', (string) ($invoice->salesOrder?->order_number ?? '-')],
                ['Quotation', (string) ($invoice->salesOrder?->quotation?->quote_number ?? '-')],
            ],
            'meta_right' => [
                ['Invoice', (string) $invoice->invoice_number],
                ['Title', (string) ($invoice->name ?? '-')],
                ['Invoice Date', CommercialPdfDocument::formatDate($invoice->invoice_date)],
                ['Due Date', CommercialPdfDocument::formatDate($invoice->due_date)],
            ],
            'items' => $items,
            'subtotal' => (float) $invoice->subtotal,
            'discount_amount' => (float) $invoice->discount_amount,
            'tax_rate' => (float) $invoice->tax_rate,
            'tax_amount' => (float) $invoice->tax_amount,
            'total_amount' => (float) $invoice->total_amount,
            'notes' => $invoice->notes,
            'terms' => is_array($invoice->terms) ? $invoice->terms : [],
            'fallback_lines' => $fallback,
        ]);
    }

    private function save(StoreInvoiceRequest $request, ?Invoice $invoice): JsonResponse
    {
        $values = $request->validated();
        $organisationId = Organisation::query()->value('id');
        $salesOrder = VehicleSalesOrder::query()->where('organisation_id', $organisationId)->findOrFail($values['sales_order_id']);
        $duplicate = Invoice::query()->where('organisation_id', $organisationId)->where('invoice_number', $values['invoice_number'])
            ->when($invoice, fn (Builder $query) => $query->where('id', '<>', $invoice->getKey()))->exists();
        abort_if($duplicate, 409, 'This invoice number is already in use.');
        $subtotalCents = collect($values['items'])->sum(fn (array $item): int => (int) round((float) $item['unit_price'] * 100) * (int) ($item['quantity'] ?? 1));
        $discountCents = (int) round((float) ($values['discount_amount'] ?? 0) * 100);
        abort_if($discountCents > $subtotalCents, 422, 'Discount cannot exceed the invoice subtotal.');
        $taxRate = (float) ($values['tax_rate'] ?? 0);
        $taxCents = (int) round(($subtotalCents - $discountCents) * $taxRate / 100);
        $attachment = $values['attachment'] ?? null;
        unset($values['attachment']);

        $savedInvoice = DB::transaction(function () use ($request, $invoice, $salesOrder, $organisationId, $values, $subtotalCents, $discountCents, $taxRate, $taxCents, $attachment): Invoice {
            $attributes = [
                'organisation_id' => $organisationId,
                'agency_id' => $salesOrder->agency_id,
                'vehicle_sales_order_id' => $salesOrder->getKey(),
                'created_by_user_id' => $invoice?->created_by_user_id ?? $request->user()->getAuthIdentifier(),
                'invoice_number' => $values['invoice_number'], 'name' => $values['name'], 'method' => $values['method'],
                'invoice_date' => $values['invoice_date'], 'due_date' => $values['due_date'], 'currency' => $salesOrder->currency,
                'subtotal' => $subtotalCents / 100, 'discount_amount' => $discountCents / 100,
                'tax_rate' => $taxRate, 'tax_amount' => $taxCents / 100,
                'total_amount' => ($subtotalCents - $discountCents + $taxCents) / 100,
                'notes' => $values['notes'] ?? null, 'terms' => $values['terms'] ?? [],
                'status' => $invoice?->status ?? 'issued',
            ];
            if ($attachment) {
                if ($invoice?->attachment_path) {
                    Storage::disk('local')->delete($invoice->attachment_path);
                }
                $attributes['attachment_path'] = $attachment->store('invoice-documents', 'local');
                $attributes['attachment_name'] = $attachment->getClientOriginalName();
            }
            $saved = $invoice ?? new Invoice;
            $saved->fill($attributes)->save();
            $saved->items()->delete();
            foreach ($values['items'] as $item) {
                $saved->items()->create([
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

            return $saved;
        });

        if ($salesOrder->status === 'confirmed') {
            $salesOrder->update([
                'status' => 'completed',
                'completed_at' => $salesOrder->completed_at ?? now(),
            ]);
        }

        return response()->json([
            'message' => $invoice ? 'Invoice updated.' : 'Invoice created.',
            'data' => new InvoiceResource($savedInvoice->load(['salesOrder.agency:id,name,region_id', 'salesOrder.agency.region:id,name', 'salesOrder.quotation:id,quote_number', 'items'])),
        ], $invoice ? 200 : 201);
    }
}
