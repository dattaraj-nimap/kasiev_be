<?php

namespace App\Http\Resources;

use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var InvoiceItem $item */
        $item = $this->resource;

        return [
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
            'line_total' => number_format((float) $item->unit_price * $item->quantity, 2, '.', ''),
        ];
    }
}
