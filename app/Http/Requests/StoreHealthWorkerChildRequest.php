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

            'address_detail' => [
                'nullable',
                'string',
                'max:255',
            ],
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
    }
}
