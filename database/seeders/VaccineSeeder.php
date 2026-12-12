<?php

namespace Database\Seeders;

use App\Models\Vaccine;
use Illuminate\Database\Seeder;

class VaccineSeeder extends Seeder
{
    public function run(): void
    {
        $vaccines = [
            'BCG',
            'OPV',
            'MR',
            'Pentavalent',
            'IPV',
            'HepB',
            'PCV13',
            'Rotavirus',
            'JE-Live',
            'DT',
            'HPV4',
        ];

        foreach ($vaccines as $vaccineName) {
            Vaccine::query()->firstOrCreate(
                ['vaccine_name' => $vaccineName],
                ['is_active' => true],
            );
        }
    }
}
