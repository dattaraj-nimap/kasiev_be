<?php

namespace App\Console\Commands;

use App\Models\Installment;
use App\Models\User;
use App\Notifications\MissedInstallmentReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendMissedInstallmentReminders extends Command
{
    protected $signature = 'installments:send-missed-reminders';

    protected $description = 'Notify agency collection staff about unpaid overdue installments';

    public function handle(): int
    {
        $today = now('Africa/Dar_es_Salaam')->toDateString();
        $remindersSent = 0;

        Installment::query()
            ->where('status', 'due')
            ->whereNull('reminder_sent_at')
            ->whereDate('due_date', '<', $today)
            ->whereHas('lease', fn ($query) => $query->where('status', 'active'))
            ->with(['lease.driver.user'])
            ->orderBy('id')
            ->chunkById(100, function ($installments) use (&$remindersSent, $today): void {
                foreach ($installments as $installment) {
                    $sent = DB::transaction(function () use ($installment, $today): bool {
                        $lockedInstallment = Installment::query()->whereKey($installment->getKey())->lockForUpdate()->first();
                        if (
                            ! $lockedInstallment
                            || $lockedInstallment->status !== 'due'
                            || $lockedInstallment->reminder_sent_at !== null
                            || $lockedInstallment->due_date->toDateString() >= $today
                        ) {
                            return false;
                        }

                        $lease = $lockedInstallment->lease()->where('status', 'active')->first();
                        if (! $lease) {
                            return false;
                        }

                        $staff = User::query()
                            ->whereHas('memberships', function ($query) use ($lease): void {
                                $query->where('agency_id', $lease->agency_id)
                                    ->where('status', 'active')
                                    ->whereHas('roles.permissions', fn ($permissionQuery) => $permissionQuery->where('code', 'manage_collections'));
                            })
                            ->get();

                        if ($staff->isEmpty()) {
                            return false;
                        }

                        $lease->loadMissing('driver.user');
                        foreach ($staff as $user) {
                            $user->notify(new MissedInstallmentReminder($lockedInstallment, $lease));
                        }

                        $lockedInstallment->update(['reminder_sent_at' => now()]);

                        return true;
                    });

                    if ($sent) {
                        $remindersSent++;
                    }
                }
            });

        $this->info("Sent {$remindersSent} missed-installment reminders.");

        return self::SUCCESS;
    }
}
