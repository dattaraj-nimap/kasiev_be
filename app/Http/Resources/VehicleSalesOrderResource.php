<?php

namespace App\Http\Resources;

use App\Models\VehicleSalesOrder;
use App\Support\RecordCode;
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
            'code' => RecordCode::for('sales-orders', $salesOrder->id),
            'name' => $salesOrder->name,
            'order_number' => $salesOrder->order_number,
            'status' => $salesOrder->status,
            'agency' => $this->whenLoaded('agency', fn (): array => [
                'id' => $salesOrder->agency->id,
                'name' => $salesOrder->agency->name,
                'region' => $salesOrder->agency->region ? [
                    'id' => $salesOrder->agency->region->id,
                    'name' => $salesOrder->agency->region->name,
                ] : null,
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
            'contract_reference' => $salesOrder->contract_reference,
            'order_date' => $salesOrder->order_date?->toDateString(),
            'delivery_date' => $salesOrder->delivery_date?->toDateString(),
            'discount_amount' => $salesOrder->discount_amount,
            'tax_rate' => $salesOrder->tax_rate,
            'tax_amount' => $salesOrder->tax_amount,
            'notes' => $salesOrder->notes,
            'terms' => $salesOrder->terms ?? [],
            'attachment' => $salesOrder->attachment_path ? [
                'available' => true,
                'name' => $salesOrder->attachment_name,
                'download_url' => route('api.v1.admin.vehicle-sales-orders.attachment', ['salesOrder' => $salesOrder->id]),
            ] : null,
            'items' => $this->whenLoaded('items', fn () => $salesOrder->items->map(fn ($item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'model' => $item->model,
                'category' => $item->category,
                'vin' => $item->vin,
                'registration_number' => $item->registration_number,
                'color' => $item->color,
                'battery_serial' => $item->battery_serial,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ])->all()),
            'total_amount' => $salesOrder->total_amount,
            'initiated_at' => $salesOrder->initiated_at?->toISOString(),
            'completed_at' => $salesOrder->completed_at?->toISOString(),
        ];
    }
}
