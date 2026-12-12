<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChildRegistrationReviewRequest extends FormRequest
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
            'correction_note' => [
                'required',
                'string',
                'min:5',
                'max:2000',
            ],
        ];
    }
}
