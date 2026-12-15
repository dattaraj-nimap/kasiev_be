<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VehicleCatalogueSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $catalogue = [
            'BYD' => ['Dolphin', 'Atto 3', 'Seal'],
            'Nissan' => ['Leaf', 'Ariya'],
            'Hyundai' => ['Kona Electric', 'IONIQ 5'],
            'Kia' => ['EV3', 'EV6'],
            'Tata' => ['Tiago EV', 'Nexon EV'],
            'MG' => ['ZS EV', 'MG4 EV'],
            'Tesla' => ['Model 3', 'Model Y'],
            'KasiEV' => ['MM City E2', 'MM Cargo E3'],
        ];

        foreach ($catalogue as $manufacturerName => $models) {
            $manufacturerId = DB::table('vehicle_manufacturers')->where('name', $manufacturerName)->value('id');
            if (! $manufacturerId) {
                $manufacturerId = DB::table('vehicle_manufacturers')->insertGetId(['name' => $manufacturerName, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }

            foreach ($models as $modelName) {
                if (! DB::table('vehicle_models')->where('manufacturer_id', $manufacturerId)->where('name', $modelName)->exists()) {
                    DB::table('vehicle_models')->insert(['manufacturer_id' => $manufacturerId, 'name' => $modelName, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }
    }
}
