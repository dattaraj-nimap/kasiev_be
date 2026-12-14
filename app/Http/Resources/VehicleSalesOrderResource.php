<?php

namespace App\Http\Resources;

use App\Models\VehicleSalesOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleSalesOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var VehicleSalesOrder $salesOrder */
        $salesOrder = $this->resource;

        return [
            'id' => $salesOrder->id,
            'order_number' => $salesOrder->order_number,
            'status' => $salesOrder->status,
            'agency' => $this->whenLoaded('agency', fn (): array => [
                'id' => $salesOrder->agency->id,
                'name' => $salesOrder->agency->name,
            ]),
            'quotation' => $this->whenLoaded('quotation', fn (): array => [
                'id' => $salesOrder->quotation->id,
                'quote_number' => $salesOrder->quotation->quote_number,
                'contract_reference' => $salesOrder->quotation->contract_reference,
                'contract_start_date' => $salesOrder->quotation->contract_start_date?->toDateString(),
                'contract_end_date' => $salesOrder->quotation->contract_end_date?->toDateString(),
                'items' => VehicleQuotationItemResource::collection($salesOrder->quotation->items),
            ]),
            'currency' => $salesOrder->currency,
            'total_amount' => $salesOrder->total_amount,
            'initiated_at' => $salesOrder->initiated_at?->toISOString(),
            'completed_at' => $salesOrder->completed_at?->toISOString(),
        ];
    }
}
