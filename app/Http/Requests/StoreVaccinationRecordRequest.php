<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVaccinationRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'child_id' => ['required', 'integer', 'exists:children,child_id'],
            'session_id' => ['nullable', 'integer', 'exists:vaccination_sessions,session_id'],
            'vaccine_id' => ['required', 'integer', 'exists:vaccines,vaccine_id'],
            'dose_number' => ['required', 'integer', 'min:1', 'max:10'],
            'administered_at' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string'],
        ];
    }
}