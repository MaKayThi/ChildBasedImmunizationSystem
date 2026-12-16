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
            'attendance' => ['required', 'array', 'min:1', 'max:1000'],
            'attendance.*.status' => ['required', Rule::in(['present', 'absent'])],
        ];
    }
}
