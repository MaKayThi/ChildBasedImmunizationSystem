<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MyVaccinationSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $updating = $this->isMethod('PUT') || $this->isMethod('PATCH');

        $rules = [
            'session_type' => ['required', Rule::in(['routine', 'catch_up'])],
            'vaccine_ids' => ['required', 'array', 'min:1', 'max:20'],
            'vaccine_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('vaccines', 'vaccine_id')->where('is_active', true),
            ],
            'milestone_age_months' => [
                Rule::requiredIf(fn (): bool => $this->input('session_type') === 'routine'),
                'nullable',
                'integer',
                'min:0',
                'max:240',
                Rule::prohibitedIf(fn (): bool => $this->input('session_type') === 'catch_up'),
            ],
            'session_name' => ['required', 'string', 'max:150'],
            'village_id' => ['required', 'integer', 'exists:wards,id'],
            'location' => ['required', 'string', 'max:255'],
            'session_date' => $updating
                ? ['required', 'date_format:Y-m-d']
                : ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'vaccines' => ['nullable', 'array', 'max:20'],
            'vaccines.*.vaccine_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('vaccines', 'vaccine_id')->where('is_active', true),
            ],
            'vaccines.*.planned_quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'children' => ['nullable', 'array', 'max:1000'],
            'children.*' => ['required', 'integer', 'distinct', 'exists:children,child_id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        if ($updating) {
            $rules['status'] = ['required', Rule::in(['planned', 'completed'])];
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'session_type' => $this->input('session_type', 'catch_up'),
        ]);

        if (! $this->has('vaccine_ids') && is_array($this->input('vaccines'))) {
            $this->merge([
                'vaccine_ids' => collect($this->input('vaccines'))
                    ->pluck('vaccine_id')
                    ->filter()
                    ->values()
                    ->all(),
            ]);
        }
    }
}
