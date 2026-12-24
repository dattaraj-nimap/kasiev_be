<?php

namespace App\Http\Resources;

use App\Models\VehicleQuotation;
use App\Support\RecordCode;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleQuotationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var VehicleQuotation $quotation */
        $quotation = $this->resource;

        return [
            'id' => $quotation->id,
            'code' => RecordCode::for('quotations', $quotation->id),
            'name' => $quotation->name,
            'quote_number' => $quotation->quote_number,
            'status' => $quotation->status,
            'agency' => $this->whenLoaded('agency', fn (): array => [
                'id' => $quotation->agency->id,
                'name' => $quotation->agency->name,
                'region' => $quotation->agency->region ? [
                    'id' => $quotation->agency->region->id,
                    'name' => $quotation->agency->region->name,
                ] : null,
            ]),
            'contract' => [
                'reference' => $quotation->contract_reference,
                'start_date' => $quotation->contract_start_date?->toDateString(),
                'end_date' => $quotation->contract_end_date?->toDateString(),
            ],
            'valid_until' => $quotation->valid_until?->toDateString(),
            'validity' => $quotation->validity,
            'currency' => $quotation->currency,
            'subtotal' => $quotation->subtotal,
            'discount_amount' => $quotation->discount_amount,
            'tax_rate' => $quotation->tax_rate,
            'tax_amount' => $quotation->tax_amount,
            'total_amount' => $quotation->total_amount,
            'notes' => $quotation->notes,
            'terms' => $quotation->terms ?? [],
            'attachment' => $quotation->attachment_path ? [
                'available' => true,
                'name' => $quotation->attachment_name,
                'download_url' => route('api.v1.admin.vehicle-quotations.attachment', ['quotation' => $quotation->id]),
            ] : null,
            'decision_note' => $quotation->decision_note,
            'sent_at' => $quotation->sent_at?->toISOString(),
            'decided_at' => $quotation->decided_at?->toISOString(),
            'items' => VehicleQuotationItemResource::collection($this->whenLoaded('items')),
            'sales_order' => $this->whenLoaded('salesOrder', fn (): ?array => $quotation->salesOrder ? [
                'id' => $quotation->salesOrder->id,
                'order_number' => $quotation->salesOrder->order_number,
                'status' => $quotation->salesOrder->status,
            ] : null),
            'created_at' => $quotation->created_at?->toISOString(),
        ];
    }
}
