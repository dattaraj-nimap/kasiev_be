<?php

namespace App\Http\Resources;

use App\Models\Invoice;
use App\Support\RecordCode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Invoice $invoice */
        $invoice = $this->resource;

        return [
            'id' => $invoice->id,
            'code' => RecordCode::for('invoices', $invoice->id),
            'invoice_number' => $invoice->invoice_number,
            'name' => $invoice->name,
            'status' => $invoice->status,
            'sales_order' => $this->whenLoaded('salesOrder', fn (): array => [
                'id' => $invoice->salesOrder->id,
                'order_number' => $invoice->salesOrder->order_number,
                'quotation' => [
                    'id' => $invoice->salesOrder->quotation?->id,
                    'quote_number' => $invoice->salesOrder->quotation?->quote_number,
                ],
            ]),
            'agency' => $this->whenLoaded('salesOrder', fn (): ?array => $invoice->salesOrder->agency ? [
                'id' => $invoice->salesOrder->agency->id,
                'name' => $invoice->salesOrder->agency->name,
                'region' => $invoice->salesOrder->agency->region ? [
                    'id' => $invoice->salesOrder->agency->region->id,
                    'name' => $invoice->salesOrder->agency->region->name,
                ] : null,
            ] : null),
            'method' => $invoice->method,
            'invoice_date' => $invoice->invoice_date?->toDateString(),
            'due_date' => $invoice->due_date?->toDateString(),
            'currency' => $invoice->currency,
            'subtotal' => $invoice->subtotal,
            'discount_amount' => $invoice->discount_amount,
            'tax_rate' => $invoice->tax_rate,
            'tax_amount' => $invoice->tax_amount,
            'total_amount' => $invoice->total_amount,
            'items' => InvoiceItemResource::collection($this->whenLoaded('items')),
            'terms' => $invoice->terms ?? [],
            'notes' => $invoice->notes,
            'attachment' => $invoice->attachment_path ? [
                'available' => true,
                'name' => $invoice->attachment_name,
                'download_url' => route('api.v1.admin.invoices.attachment', ['invoice' => $invoice->id]),
            ] : null,
            'created_at' => $invoice->created_at?->toISOString(),
        ];
    }
}
