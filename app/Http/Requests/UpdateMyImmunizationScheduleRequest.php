<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdateMyImmunizationScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activeRole = $this->attributes->get('activeRole');

        return $this->user() !== null
            && $activeRole !== null
            && Str::slug($activeRole->name) === 'health-worker';
    }

    public function rules(): array
    {
        return [
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'reminder_date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
