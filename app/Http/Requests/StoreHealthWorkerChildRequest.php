<?php

namespace App\Http\Requests;

use App\Services\ChildManagementService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHealthWorkerChildRequest extends FormRequest
{
    private const GUARDIAN_RELATIONSHIPS = [
        'Mother',
        'Father',
        'Parent',
        'Grandparent',
        'Sibling',
        'Other',
    ];

    public function authorize(): bool
    {
        $activeRole = $this->attributes->get('activeRole');

        return $this->user() !== null
            && $activeRole !== null
            && str($activeRole->name)->slug()->value() === 'health-worker';
    }

    public function rules(): array
    {
        $wardIds = app(ChildManagementService::class)
            ->activeWardIds((int) $this->user()->getKey());

        return [
            'child_name' => [
                'required',
                'string',
                'max:150',
            ],

            'sex_value_id' => [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id'),
            ],

            'date_of_birth' => [
                'required',
                'date',
                'before_or_equal:today',
                'after:' . today()->subYears(18)->toDateString(),
            ],

            'birth_weight' => [
                'nullable',
                'numeric',
                'between:0.1,15',
            ],

            'place_of_birth' => [
                'nullable',
                'string',
                'max:200',
            ],

            'household_id' => [
                'nullable',
                'string',
                'max:100',
            ],

            'guardian_name' => [
                'required',
                'string',
                'max:150',
            ],

            'relationship' => [
                'required',
                Rule::in(self::GUARDIAN_RELATIONSHIPS),
            ],

            'guardian_phone' => [
                'required',
                'string',
                'max:30',
                'regex:/^[0-9+\-\s()]{6,30}$/',
            ],

            'guardian_email' => [
                'nullable',
                'email',
                'max:150',
            ],

            'township_id' => [
                'required',
                'integer',
                'exists:townships,id',
            ],

            'ward_id' => [
                'required',
                'integer',
                Rule::in($wardIds->all()),
            ],

            'village_name' => [
                'required',
                'string',
                'max:150',
            ],

            'address_detail' => [
                'nullable',
                'string',
                'max:255',
            ],

            'prior_vaccinations' => [
                'nullable',
                'array',
                'max:100',
            ],

            'prior_vaccinations.*' => [
                'array',
            ],

            'prior_vaccinations.*.vaccine_id' => [
                'required',
                'integer',
                Rule::exists('vaccines', 'vaccine_id'),
            ],

            'prior_vaccinations.*.dose_number' => [
                'required',
                'integer',
                'between:1,100',
            ],

            'prior_vaccinations.*.administered_at' => [
                'required',
                'date',
                'before_or_equal:today',
                'after_or_equal:date_of_birth',
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $seenDoses = [];
            $priorVaccinations = $this->input('prior_vaccinations', []);

            if (is_array($priorVaccinations)) {
                foreach ($priorVaccinations as $index => $vaccination) {
                    if (
                        ! is_array($vaccination)
                        || ! isset($vaccination['vaccine_id'], $vaccination['dose_number'])
                        || ! is_scalar($vaccination['vaccine_id'])
                        || ! is_scalar($vaccination['dose_number'])
                    ) {
                        continue;
                    }

                    $doseKey = $vaccination['vaccine_id'].':'.$vaccination['dose_number'];
                    if (isset($seenDoses[$doseKey])) {
                        $validator->errors()->add(
                            "prior_vaccinations.$index.dose_number",
                            'Each vaccine dose can only be entered once.'
                        );
                        continue;
                    }

                    $seenDoses[$doseKey] = true;
                }
            }

            if (
                $validator->errors()->has('sex_value_id')
                || ! $this->filled('sex_value_id')
            ) {
                return;
            }

            if (! app(ChildManagementService::class)
                ->isActiveGenderOption((int) $this->input('sex_value_id'))) {
                $validator->errors()->add(
                    'sex_value_id',
                    'Please select a valid active gender option.'
                );
            }
        });
    }
}
