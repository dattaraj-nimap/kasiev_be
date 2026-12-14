<?php

namespace Database\Seeders;

use App\Models\Membership;
use App\Models\Organisation;
use Illuminate\Database\Seeder;

class OrganisationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $organisation = Organisation::query()->first();

        if (! $organisation) {
            $organisation = Organisation::query()->create([
                'name' => 'KasiEV',
                'slug' => 'kasiev',
                'status' => 'active',
                'timezone' => 'Africa/Dar_es_Salaam',
                'currency' => 'TZS',
            ]);
        }

        Membership::query()
            ->whereNull('organisation_id')
            ->whereHas('roles', fn ($query) => $query->where('slug', 'superadmin'))
            ->update(['organisation_id' => $organisation->getKey()]);
    }
}
