<?php

namespace App\Http\Resources;

use App\Models\VehicleQuotationItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleQuotationItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var VehicleQuotationItem $item */
        $item = $this->resource;

        return [
            'id' => $item->id,
            'name' => $item->name,
            'manufacturer' => $item->manufacturer,
            'model' => $item->model,
            'vin' => $item->vin,
            'quantity' => $item->quantity,
            'unit_price' => $item->unit_price,
            'assigned_vehicles' => $this->whenLoaded('agencyAssignments', fn (): array => $item->agencyAssignments->map(fn ($assignment): array => [
                'id' => $assignment->vehicle->id,
                'name' => $assignment->vehicle->name,
                'category' => $assignment->vehicle->category,
                'registration_number' => $assignment->vehicle->registration_number,
                'vin' => $assignment->vehicle->vin,
                'color' => $assignment->vehicle->color,
                'battery_serial' => $assignment->vehicle->battery_serial,
            ])->all()),
        ];
    }
}
