<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MyVillagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activeRole = $this->attributes->get('activeRole');

        return $this->user() !== null
            && $activeRole !== null
            && str($activeRole->name)->slug()->value() === 'health-worker';
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'ward_id' => ['nullable', 'integer', 'exists:wards,id'],
        ];
    }
}
