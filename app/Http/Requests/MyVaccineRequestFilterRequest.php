<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class MyVaccineRequestFilterRequest extends FormRequest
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
        if ($this->routeIs('role.my-vaccine-requests.create')) {
            return [
                'session_id' => ['nullable', 'string', 'max:20'],
            ];
        }

        return [
            'search' => ['nullable', 'string', 'max:100'],
            'village_id' => ['nullable', 'integer', 'exists:wards,id'],
            'status' => ['nullable', Rule::in([
                'pending',
                'approved',
                'shipped',
                'received',
                'rejected',
            ])],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }
}
