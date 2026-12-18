<?php

namespace Database\Seeders;

use App\Models\NotificationSetting;
use App\Models\Organisation;
use Illuminate\Database\Seeder;

class NotificationSettingsSeeder extends Seeder
{
    public function run(): void
    {
        Organisation::query()->pluck('id')->each(function (int $orgId): void {
            NotificationSetting::seedForOrganisation($orgId);
        });
    }
}

