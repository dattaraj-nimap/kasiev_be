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
        abort_unless($lease->status === 'approved', 409, 'Only approved leases can be activated by vehicle handover.');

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

        $totalCents = (int) round((float) $lease->total_amount * 100);
        $installmentCount = (int) $lease->installment_count;
        abort_unless($totalCents >= $installmentCount, 422, 'The total amount must cover at least TZS 0.01 for each installment.');
        $baseInstallmentCents = intdiv($totalCents, $installmentCount);
        $remainderCents = $totalCents % $installmentCount;
        foreach ($dueDates as $index => $dueDate) {
            $installmentCents = $baseInstallmentCents + ($index < $remainderCents ? 1 : 0);

            Installment::query()->create([
                'lease_id' => $lease->getKey(),
                'installment_number' => $index + 1,
                'name' => $lease->name ? $lease->name.' '.($index + 1) : null,
                'due_date' => $dueDate->toDateString(),
                'amount' => number_format($installmentCents / 100, 2, '.', ''),
                'status' => 'due',
            ]);
        }

        return $lease->fresh();
    }
}
