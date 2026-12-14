<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ReceiveMyVaccineRequestRequest extends FormRequest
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
        return [];
    }
}
