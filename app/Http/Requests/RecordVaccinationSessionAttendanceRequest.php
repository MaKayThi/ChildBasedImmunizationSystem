<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordVaccinationSessionAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'attendance' => ['sometimes', 'array', 'max:1000'],
            'attendance.*' => ['array'],
            'attendance.*.status' => ['nullable', Rule::in(['present', 'absent'])],
            'attendance.*.schedule_ids' => ['sometimes', 'array', 'max:20'],
            'attendance.*.schedule_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:vaccination_schedules,schedule_id',
            ],
        ];
    }
}
