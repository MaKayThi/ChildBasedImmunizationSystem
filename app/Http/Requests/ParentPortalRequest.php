<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ParentPortalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('parent-portal.view') ?? false;
    }

    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
