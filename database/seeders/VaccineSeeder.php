<?php

namespace Database\Seeders;

use App\Models\Vaccine;
use Illuminate\Database\Seeder;

class VaccineSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['BCG', 'OPV', 'MR', 'Pentavalent', 'IPV'] as $vaccineName) {
            Vaccine::query()->firstOrCreate(
                ['vaccine_name' => $vaccineName],
                ['is_active' => true],
            );
        }
    }
}
