<?php

namespace App\Http\Resources;

use App\Models\Installment;
use App\Models\Lease;
use App\Support\RecordCode;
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
            'code' => RecordCode::for('agreements', $lease->id),
            'lease_number' => $lease->lease_number,
            'name' => $lease->name,
            'plan' => $lease->plan,
            'frequency' => $lease->frequency,
            'agreement_date' => $lease->agreement_date?->toDateString(),
            'total_amount' => $lease->total_amount,
            'deposit' => $lease->deposit,
            'daily_installment' => $lease->daily_installment,
            'installment_count' => $lease->installment_count,
            'installments' => $this->whenLoaded(
                'installments',
                fn (): array => $lease->installments->map(fn (Installment $installment): array => [
                    'id' => $installment->id,
                    'installment_number' => $installment->installment_number,
                    'due_date' => $installment->due_date?->toDateString(),
                    'amount' => $installment->amount,
                    'status' => $installment->status,
                    'paid_at' => $installment->paid_at?->toISOString(),
                ])->values()->all(),
            ),
            'start_date' => $lease->start_date?->toDateString(),
            'first_due_date' => $lease->first_due_date?->toDateString(),
            'end_date' => $lease->end_date?->toDateString(),
            'delivered_at' => $lease->delivered_at?->toDateString(),
            'status' => $lease->status,
            'grace_days' => $lease->grace_days,
            'method' => $lease->method,
            'rationale' => $lease->rationale,
            'disclosure_version' => $lease->disclosure_version,
            'disclosure_date' => $lease->disclosure_date?->toDateString(),
            'fee_disclosure' => $lease->fee_disclosure,
            'ownership_terms' => $lease->ownership_terms,
            'early_settlement' => $lease->early_settlement,
            'default_terms' => $lease->default_terms,
            'notes' => $lease->notes,
            'attachment' => $lease->attachment_path ? [
                'available' => true,
                'name' => $lease->attachment_name,
                'download_url' => route('api.v1.workspace.attachment', ['module' => 'agreements', 'id' => $lease->id]),
            ] : null,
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
