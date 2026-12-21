<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VillageManagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage master data') ?? false;
    }

    public function rules(): array
    {
        // Village list and export filters
        if ($this->routeIs(
            'role.villages.index',
            'role.villages.export'
        )) {
            return [
                'search' => ['nullable', 'string', 'max:100'],
                'township_id' => [
                    'nullable',
                    'integer',
                    'exists:townships,id',
                ],
            ];
        }

        // Create a new village
        if ($this->routeIs('role.villages.store')) {
            return [
                'township_id' => [
                    'required',
                    'integer',
                    'exists:townships,id',
                ],
                'parent_ward_id' => [
                    'required',
                    'integer',
                    Rule::exists('wards', 'id')->where(fn ($query) => $query
                        ->where('township_id', $this->input('township_id'))
                        ->whereNull('parent_ward_id')),
                ],
                'name' => ['required', 'string', 'max:255'],
                'name_local' => ['nullable', 'string', 'max:255'],
                'postal_code' => ['nullable', 'string', 'max:20'],
            ];
        }

        return [];
    }
}
