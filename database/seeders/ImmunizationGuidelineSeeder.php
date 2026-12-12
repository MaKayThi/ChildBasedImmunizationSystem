<?php

namespace Database\Seeders;

use App\Models\ImmunizationGuideline;
use App\Models\Vaccine;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImmunizationGuidelineSeeder extends Seeder
{
    public function run(): void
    {
        $version = 'MM-EPI-2025-07';

        $guidelines = [
            // Birth doses
            ['vaccine' => 'BCG', 'dose' => 1, 'age_months' => 0, 'max_age_months' => 2],
            ['vaccine' => 'HepB', 'dose' => 1, 'age_months' => 0],

            // Pentavalent
            ['vaccine' => 'Pentavalent', 'dose' => 1, 'age_months' => 2],
            ['vaccine' => 'Pentavalent', 'dose' => 2, 'age_months' => 4],
            ['vaccine' => 'Pentavalent', 'dose' => 3, 'age_months' => 6],
            ['vaccine' => 'Pentavalent', 'dose' => 4, 'age_months' => 18],

            // Oral polio
            ['vaccine' => 'OPV', 'dose' => 1, 'age_months' => 2],
            ['vaccine' => 'OPV', 'dose' => 2, 'age_months' => 4],
            ['vaccine' => 'OPV', 'dose' => 3, 'age_months' => 6],

            // Pneumococcal conjugate
            ['vaccine' => 'PCV13', 'dose' => 1, 'age_months' => 2],
            ['vaccine' => 'PCV13', 'dose' => 2, 'age_months' => 4],
            ['vaccine' => 'PCV13', 'dose' => 3, 'age_months' => 6],

            // Rotavirus
            ['vaccine' => 'Rotavirus', 'dose' => 1, 'age_months' => 2],
            ['vaccine' => 'Rotavirus', 'dose' => 2, 'age_months' => 4],

            // Inactivated polio
            ['vaccine' => 'IPV', 'dose' => 1, 'age_months' => 4],

            // Japanese encephalitis
            ['vaccine' => 'JE-Live', 'dose' => 1, 'age_months' => 9],

            // Measles and rubella
            ['vaccine' => 'MR', 'dose' => 1, 'age_months' => 9],
            ['vaccine' => 'MR', 'dose' => 2, 'age_months' => 18],

            // School-entry DT: fifth dose in the national series
            ['vaccine' => 'DT', 'dose' => 5, 'age_months' => 60],

            // HPV: girls aged 9–10 years
            [
                'vaccine' => 'HPV4',
                'dose' => 1,
                'age_months' => 108,
                'max_age_months' => 120,
                'target_sex' => 'female',
            ],
        ];

        DB::transaction(function () use ($guidelines, $version): void {
            foreach ($guidelines as $item) {
                $vaccine = Vaccine::query()
                    ->where('vaccine_name', $item['vaccine'])
                    ->first();

                if (! $vaccine) {
                    throw new RuntimeException(
                        "Vaccine not found: {$item['vaccine']}"
                    );
                }

                ImmunizationGuideline::query()->updateOrCreate(
                    [
                        'vaccine_id' => $vaccine->vaccine_id,
                        'dose_number' => $item['dose'],
                        'version' => $version,
                    ],
                    [
                        'guideline_name' => 'Myanmar Routine EPI - '
                            . $item['vaccine']
                            . ' Dose '
                            . $item['dose'],
                        'recommended_age_months' => $item['age_months'],
                        'recommended_age_days' => null,
                        'minimum_age_months' => null,
                        'minimum_age_days' => null,
                        'maximum_age_months' => $item['max_age_months'] ?? null,
                        'maximum_age_days' => null,
                        'minimum_interval_months' => null,
                        'minimum_interval_days' => null,
                        'target_sex' => $item['target_sex'] ?? null,
                        'effective_from' => null,
                        'effective_until' => null,
                        'notes' => 'Myanmar routine childhood immunization '
                            . 'schedule. Recommended ages cross-checked '
                            . 'against WHO/UNICEF national schedule data. '
                            . 'Clinical minimum ages and intervals require '
                            . 'confirmation from an authorized EPI source.',
                        'is_active' => true,
                    ]
                );
            }
        });
    }
}
