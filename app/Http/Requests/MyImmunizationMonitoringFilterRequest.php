<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MyImmunizationMonitoringFilterRequest extends FormRequest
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
            'search' => ['nullable', 'string', 'max:100'],
            'village_id' => ['nullable', 'integer', 'exists:wards,id'],
            'vaccine_id' => ['nullable', 'integer', 'exists:vaccines,vaccine_id'],
            'status' => ['nullable', Rule::in(['upcoming', 'overdue', 'skipped', 'completed', 'manual-review'])],
            'tab' => ['nullable', Rule::in(['all', 'upcoming', 'due-overdue', 'defaulter-follow-up', 'manual-review'])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }
}
