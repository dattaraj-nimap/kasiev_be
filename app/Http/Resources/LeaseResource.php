<?php

namespace App\Http\Resources;

use App\Models\Lease;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Lease $lease */
        $lease = $this->resource;

        return [
            'id' => $lease->id,
            'lease_number' => $lease->lease_number,
            'total_amount' => $lease->total_amount,
            'daily_installment' => $lease->daily_installment,
            'installment_count' => $lease->installment_count,
            'start_date' => $lease->start_date?->toDateString(),
            'end_date' => $lease->end_date?->toDateString(),
            'delivered_at' => $lease->delivered_at?->toDateString(),
            'status' => $lease->status,
            'driver' => $this->whenLoaded('driver', fn (): ?array => $lease->driver ? [
                'id' => $lease->driver->id,
                'driver_number' => $lease->driver->driver_number,
                'name' => $lease->driver->user?->name,
            ] : null),
            'vehicle' => $lease->vehicle ? [
                'id' => $lease->vehicle->id,
                'registration_number' => $lease->vehicle->registration_number,
                'manufacturer' => $lease->vehicle->manufacturer,
                'model' => $lease->vehicle->model,
                'vin' => $lease->vehicle->vin,
                'color' => $lease->vehicle->color,
            ] : null,
            'installment_summary' => $this->when(isset($lease->installments_count), fn (): array => [
                'total' => (int) $lease->installments_count,
                'paid' => (int) $lease->paid_installments_count,
                'due' => (int) $lease->due_installments_count,
                'paid_amount' => number_format((float) ($lease->paid_installment_amount ?? 0), 2, '.', ''),
                'remaining_amount' => number_format(max(0, (float) $lease->total_amount - (float) ($lease->paid_installment_amount ?? 0)), 2, '.', ''),
            ]),
            'updated_at' => $lease->updated_at?->toISOString(),
        ];
    }
}
