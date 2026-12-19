<?php

namespace App\Http\Requests;

use App\Services\ChildManagementService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ParentChildRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();
        if (! $user) {
            return;
        }

        $addresses = $user->addresses()
            ->orderByDesc('is_default')
            ->latest()
            ->get(['ward_id', 'is_default']);
        $address = $addresses->firstWhere('is_default', true)
            ?? ($addresses->count() === 1 ? $addresses->first() : null);

        $this->merge(['ward_id' => $address?->ward_id]);
    }

    public function rules(): array
    {
        return [
            'child_name' => [
                'required',
                'string',
                'max:150',
            ],

            'date_of_birth' => [
                'required',
                'date',
                'before_or_equal:today',
                'after:' . today()->subYears(18)->toDateString(),
            ],

            'ward_id' => [
                'required',
                'integer',
                Rule::exists('wards', 'id'),
            ],

            'sex_value_id' => [
                'nullable',
                'integer',
                Rule::exists('master_data_items', 'id'),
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

            'birth_registration_number' => [
                'nullable',
                'string',
                'max:100',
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
                'exists:vaccines,vaccine_id',
            ],

            'prior_vaccinations.*.dose_number' => [
                'required',
                'integer',
                'between:1,100',
            ],

            'prior_vaccinations.*.administered_at' => [
                'nullable',
                'date',
                'before_or_equal:today',
                'after_or_equal:date_of_birth',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'ward_id.required' => 'Add a profile address with a village, or set one as your default, before registering your child.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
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

        $validator->after(function ($validator): void {
            $priorVaccinations = $this->input('prior_vaccinations', []);
            if (! is_array($priorVaccinations)) {
                return;
            }

            $seen = [];

            foreach ($priorVaccinations as $index => $vaccination) {
                if (! is_array($vaccination) || empty($vaccination['vaccine_id']) || empty($vaccination['dose_number'])) {
                    continue;
                }

                $key = $vaccination['vaccine_id'].':'.$vaccination['dose_number'];
                if (isset($seen[$key])) {
                    $validator->errors()->add(
                        "prior_vaccinations.{$index}.dose_number",
                        'Each vaccine dose can only be listed once.'
                    );
                }

                $seen[$key] = true;
            }
        });
    }
}
