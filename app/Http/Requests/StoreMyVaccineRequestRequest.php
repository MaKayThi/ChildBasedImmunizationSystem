<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreMyVaccineRequestRequest extends FormRequest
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
            'village_id' => ['required', 'integer', 'exists:wards,id'],
            'needed_by_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'vaccines' => ['required', 'array', 'min:1', 'max:20'],
            'vaccines.*.vaccine_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('vaccines', 'vaccine_id')->where('is_active', true),
            ],
            'vaccines.*.requested_quantity' => [
                'required',
                'integer',
                'min:1',
                'max:2147483647',
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
