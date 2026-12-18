<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
        $this->call(WorkspaceModuleSeeder::class);
        $this->call(RegionsSeeder::class);
        $this->call(OrganisationSeeder::class);
        $this->call(VehicleCatalogueSeeder::class);
    }
}
