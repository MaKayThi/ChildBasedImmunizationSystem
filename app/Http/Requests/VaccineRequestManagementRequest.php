<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VaccineRequestManagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage master data') ?? false;
    }

    public function rules(): array
    {
        // Request list and export filters
        if ($this->routeIs(
            'role.vaccine-requests.index',
            'role.vaccine-requests.export'
        )) {
            return [
                'search' => ['nullable', 'string', 'max:100'],
                'village_id' => ['nullable', 'integer', 'exists:wards,id'],
                'vaccine_id' => ['nullable', 'integer', 'exists:vaccines,vaccine_id'],
                'status' => ['nullable', 'string', 'max:50'],
                'needed_by' => ['nullable', 'date_format:Y-m-d'],
            ];
        }

        // Admin approval
        if ($this->routeIs('role.vaccine-requests.approve')) {
            return [
                'approved_quantities' => ['required', 'array', 'min:1'],
                'approved_quantities.*' => ['required', 'integer', 'min:0'],
            ];
        }

        // Admin rejection
        if ($this->routeIs('role.vaccine-requests.reject')) {
            return [
                'reason' => ['required', 'string', 'max:1000'],
            ];
        }

        return [];
    }
}
