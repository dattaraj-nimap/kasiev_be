<?php

namespace App\Http\Resources;

use App\Models\Installment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminArrearsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Installment $installment */
        $installment = $this->resource;
        $lease = $installment->lease;
        $driver = $lease->driver;

        return [
            'installment_id' => $installment->id,
            'installment_number' => $installment->installment_number,
            'due_date' => $installment->due_date->toDateString(),
            'amount' => $installment->amount,
            'lease' => [
                'id' => $lease->id,
                'lease_number' => $lease->lease_number,
            ],
            'agency' => [
                'id' => $lease->agency->id,
                'name' => $lease->agency->name,
            ],
            'driver' => [
                'id' => $driver->id,
                'driver_number' => $driver->driver_number,
                'name' => $driver->user?->name,
                'phone' => $driver->user?->phone,
            ],
        ];
    }
}
