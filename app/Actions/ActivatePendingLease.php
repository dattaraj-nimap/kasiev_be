<?php

namespace App\Actions;

use App\Models\Installment;
use App\Models\Lease;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;

class ActivatePendingLease
{
    public function __invoke(Lease $lease, CarbonImmutable $handoverDate): Lease
    {
        abort_unless($lease->status === 'pending', 409, 'Only pending leases can be activated by vehicle handover.');

        $vehicle = Vehicle::query()
            ->whereKey($lease->vehicle_id)
            ->where('agency_id', $lease->agency_id)
            ->lockForUpdate()
            ->firstOrFail();
        $assignment = $vehicle->currentAgencyAssignment()->first();
        abort_unless($vehicle->status === 'assigned' && $assignment, 409, 'The lease vehicle must remain assigned to the agency before handover.');

        $frequency = $lease->frequency ?? 'Daily';
        $dueDates = [];
        $nextDueDate = $handoverDate;
        for ($number = 0; $number < $lease->installment_count; $number++) {
            $dueDates[] = $nextDueDate;
            $nextDueDate = match ($frequency) {
                'Weekly' => $nextDueDate->addWeek(),
                'Monthly' => $nextDueDate->addMonthNoOverflow(),
                default => $nextDueDate->addDay(),
            };
        }

        $endDate = $dueDates[array_key_last($dueDates)];
        abort_unless(
            $handoverDate->greaterThanOrEqualTo($assignment->contract_start_date ?? $handoverDate)
                && ($assignment->contract_end_date === null || $endDate->lessThanOrEqualTo($assignment->contract_end_date)),
            409,
            'The handover date and installment schedule must fall within the agency vehicle contract dates.',
        );

        $lease->update([
            'start_date' => $handoverDate->toDateString(),
            'first_due_date' => $handoverDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'delivered_at' => $handoverDate->toDateString(),
            'status' => 'active',
        ]);

        foreach ($dueDates as $index => $dueDate) {
            Installment::query()->create([
                'lease_id' => $lease->getKey(),
                'installment_number' => $index + 1,
                'name' => $lease->name ? $lease->name.' '.($index + 1) : null,
                'due_date' => $dueDate->toDateString(),
                'amount' => $lease->daily_installment,
                'status' => 'due',
            ]);
        }

        return $lease->fresh();
    }
}
