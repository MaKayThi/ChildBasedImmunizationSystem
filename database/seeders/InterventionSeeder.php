<?php

namespace Database\Seeders;

use App\Models\Intervention;
use Illuminate\Database\Seeder;

class InterventionSeeder extends Seeder
{
    public function run(): void
    {
        $interventions = [
            [
                'name' => 'Vaccination',
                'slug' => 'vaccination',
            ],
            [
                'name' => 'Health Education',
                'slug' => 'health-education',
            ],
            [
                'name' => 'Disease Surveillance',
                'slug' => 'disease-surveillance',
            ],
            [
                'name' => 'Case Referral',
                'slug' => 'case-referral',
            ],
            [
                'name' => 'Nutrition Screening',
                'slug' => 'nutrition-screening',
            ],
            [
                'name' => 'Supplementation',
                'slug' => 'supplementation',
            ],
        ];

        foreach ($interventions as $intervention) {
            Intervention::query()->firstOrCreate(
                ['slug' => $intervention['slug']],
                [
                    'name' => $intervention['name'],
                    'is_active' => true,
                ],
            );
        }
    }
}
