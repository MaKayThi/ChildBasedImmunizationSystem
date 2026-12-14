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
            'village_id' => ['required', 'integer', 'exists:wards,id'],
            'session_date' => ['required', 'date_format:Y-m-d'],
            'vaccine_ids' => ['required', 'array', 'min:1', 'max:20'],
            'vaccine_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('vaccines', 'vaccine_id')->where('is_active', true),
            ],
            'session_id' => ['nullable', 'integer', 'exists:vaccination_sessions,session_id'],
        ];
    }
}
