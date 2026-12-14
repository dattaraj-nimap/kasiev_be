<?php

namespace App\Notifications;

use App\Models\Installment;
use App\Models\Lease;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MissedInstallmentReminder extends Notification
{
    use Queueable;

    public function __construct(public Installment $installment, public Lease $lease) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'missed_installment',
            'title' => 'Missed daily installment',
            'message' => 'A daily installment has not been paid.',
            'installment_id' => $this->installment->getKey(),
            'installment_number' => $this->installment->installment_number,
            'due_date' => $this->installment->due_date?->toDateString(),
            'amount' => $this->installment->amount,
            'lease_id' => $this->lease->getKey(),
            'lease_number' => $this->lease->lease_number,
            'driver_id' => $this->lease->driver_id,
            'driver_name' => $this->lease->driver?->user?->name,
            'agency_id' => $this->lease->agency_id,
        ];
    }
}
