<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $regions = ['Dar es Salaam', 'Dodoma', 'Arusha', 'Mwanza', 'Morogoro', 'Tanga', 'Mbeya', 'Kilimanjaro'];

        foreach ($regions as $name) {
            Region::query()->updateOrCreate(
                ['name' => $name, 'country_code' => 'TZ'],
                ['is_active' => true],
            );
        }
    }
}
