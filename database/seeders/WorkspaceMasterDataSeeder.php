<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WorkspaceMasterDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $this->seedIfEmpty('regions', [
            ['name' => 'Dar es Salaam', 'code' => 'DAR', 'country_code' => 'TZ', 'is_active' => true, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Dodoma', 'code' => 'DOD', 'country_code' => 'TZ', 'is_active' => true, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Arusha', 'code' => 'ARU', 'country_code' => 'TZ', 'is_active' => true, 'active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->seedIfEmpty('districts', [
            ['name' => 'Ilala', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Kinondoni', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Temeke', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->seedIfEmpty('support_categories', [
            ['name' => 'Payments', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Lease', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Vehicle service', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->seedIfEmpty('vehicle_categories', [
            ['name' => 'Motorcycle', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Three-wheeler', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Car', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->seedIfEmpty('vehicle_manufacturers', [
            ['name' => 'BYD', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Nissan', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Hyundai', 'active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        if (DB::table('vehicle_models')->exists()) {
            return;
        }

        $manufacturers = DB::table('vehicle_manufacturers')->pluck('id', 'name')->all();
        $modelNames = ['BYD' => 'Dolphin', 'Nissan' => 'Leaf', 'Hyundai' => 'Kona Electric'];
        $modelRecords = [];

        foreach ($modelNames as $manufacturerName => $modelName) {
            if (isset($manufacturers[$manufacturerName])) {
                $modelRecords[] = [
                    'manufacturer_id' => $manufacturers[$manufacturerName],
                    'name' => $modelName,
                    'active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        $sampleIndex = 1;
        while (count($modelRecords) < 3 && $manufacturers !== []) {
            foreach ($manufacturers as $manufacturerName => $manufacturerId) {
                if (count($modelRecords) >= 3) {
                    break;
                }

                $modelRecords[] = [
                    'manufacturer_id' => $manufacturerId,
                    'name' => $manufacturerName.' Sample Model '.$sampleIndex,
                    'active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $sampleIndex++;
        }

        if ($modelRecords !== []) {
            DB::table('vehicle_models')->insert($modelRecords);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $records
     */
    private function seedIfEmpty(string $table, array $records): void
    {
        if ($records !== [] && ! DB::table($table)->exists()) {
            DB::table($table)->insert($records);
        }
    }
}
