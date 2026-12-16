<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EligibleMyVaccinationSessionChildrenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'session_type' => ['required', Rule::in(['routine', 'catch_up'])],
            'milestone_age_months' => [
                Rule::requiredIf(fn (): bool => $this->input('session_type') === 'routine'),
                'nullable',
                'integer',
                'min:0',
                'max:240',
                Rule::prohibitedIf(fn (): bool => $this->input('session_type') === 'catch_up'),
            ],
            'village_id' => [
                Rule::requiredIf(fn (): bool => $this->input('session_type') === 'catch_up'),
                'nullable',
                'integer',
                'exists:wards,id',
            ],
            'session_date' => ['required', 'date_format:Y-m-d'],
            'vaccine_ids' => ['sometimes', 'array', 'min:1', 'max:20'],
            'vaccine_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('vaccines', 'vaccine_id')->where('is_active', true),
            ],
            'session_id' => ['nullable', 'integer', 'exists:vaccination_sessions,session_id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'session_type' => $this->input('session_type', 'catch_up'),
        ]);
    }
}
