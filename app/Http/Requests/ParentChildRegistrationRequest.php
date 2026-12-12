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
                'exists:wards,id',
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
