<?php

namespace App\Http\Resources;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Payment $payment */
        $payment = $this->resource;

        return [
            'id' => $payment->id,
            'lease_number' => $payment->lease?->lease_number,
            'installments_covered' => $payment->installments_covered,
            'due_through' => $payment->due_through?->toDateString(),
            'amount' => $payment->amount,
            'payment_method' => $payment->payment_method,
            'source' => $payment->source,
            'status' => $payment->status,
            'reference' => $payment->reference,
            'review_note' => $payment->review_note,
            'submitted_at' => $payment->submitted_at?->toISOString(),
            'reviewed_at' => $payment->reviewed_at?->toISOString(),
            'driver' => $this->whenLoaded('driver', fn (): ?array => $payment->driver ? [
                'id' => $payment->driver->id,
                'driver_number' => $payment->driver->driver_number,
                'name' => $payment->driver->user?->name,
                'phone' => $payment->driver->user?->phone,
            ] : null),
        ];
    }
}
