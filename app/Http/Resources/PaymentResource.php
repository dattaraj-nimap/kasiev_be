<?php

namespace App\Http\Resources;

use App\Models\Payment;
use App\Support\RecordCode;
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
            'code' => RecordCode::for('payments', $payment->id),
            'lease_number' => $payment->lease?->lease_number,
            'invoice_number' => $payment->invoice?->invoice_number,
            'name' => $payment->name,
            'payer' => $payment->payer,
            'currency' => $payment->currency,
            'payment_date' => $payment->payment_date?->toDateString(),
            'settled_date' => $payment->settled_date?->toDateString(),
            'received_date' => ($payment->settled_date ?? $payment->payment_date ?? $payment->reviewed_at ?? $payment->driver_submitted_at ?? $payment->submitted_at)?->toDateString(),
            'method' => $payment->method,
            'channel' => $payment->channel,
            'notes' => $payment->notes,
            'attachment' => $payment->attachment_path ? [
                'available' => true,
                'name' => $payment->attachment_name,
                'download_url' => route('api.v1.workspace.attachment', ['module' => 'payments', 'id' => $payment->id]),
            ] : null,
            'installments_covered' => $payment->installments_covered,
            'installment_allocation' => $payment->installment_allocation,
            'installment_id' => $payment->installment_id,
            'lease_id' => $payment->lease_id,
            'due_through' => $payment->due_through?->toDateString(),
            'amount' => $payment->amount,
            'payment_method' => $payment->payment_method,
            'source' => $payment->source,
            'status' => $payment->status,
            'pesapal_status' => $payment->payment_method === 'pesapal' ? $payment->pesapal_status : null,
            'reference' => $payment->reference,
            'review_note' => $payment->review_note,
            'submitted_at' => $payment->submitted_at?->toISOString(),
            'driver_submitted_at' => $payment->driver_submitted_at?->toISOString(),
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
