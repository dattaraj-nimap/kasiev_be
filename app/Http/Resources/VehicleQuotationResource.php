<?php

namespace App\Http\Resources;

use App\Models\VehicleQuotation;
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
            'quote_number' => $quotation->quote_number,
            'status' => $quotation->status,
            'agency' => $this->whenLoaded('agency', fn (): array => [
                'id' => $quotation->agency->id,
                'name' => $quotation->agency->name,
            ]),
            'contract' => [
                'reference' => $quotation->contract_reference,
                'start_date' => $quotation->contract_start_date?->toDateString(),
                'end_date' => $quotation->contract_end_date?->toDateString(),
            ],
            'valid_until' => $quotation->valid_until?->toDateString(),
            'currency' => $quotation->currency,
            'subtotal' => $quotation->subtotal,
            'discount_amount' => $quotation->discount_amount,
            'tax_rate' => $quotation->tax_rate,
            'tax_amount' => $quotation->tax_amount,
            'total_amount' => $quotation->total_amount,
            'notes' => $quotation->notes,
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
