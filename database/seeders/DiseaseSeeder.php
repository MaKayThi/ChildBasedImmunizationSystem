<?php

namespace Database\Seeders;

use App\Models\Disease;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DiseaseSeeder extends Seeder
{
    public function run(): void
    {
        $diseases = [
            'Measles',
            'Rubella',
            'Poliomyelitis',
            'Diphtheria',
            'Pertussis',
            'Tetanus',
            'Tuberculosis',
            'Hepatitis B',
            'Haemophilus influenzae type b (Hib)',
            'Japanese Encephalitis',
            'Rotavirus Disease',
            'Pneumococcal Disease',
            'Cholera',
        ];

        foreach ($diseases as $name) {
            Disease::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'is_active' => true,
                ],
            );
        }
    }
}
