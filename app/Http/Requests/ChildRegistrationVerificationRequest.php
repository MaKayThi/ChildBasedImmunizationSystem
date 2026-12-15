<?php

namespace App\Http\Requests;

use App\Models\ChildRegistration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ChildRegistrationVerificationRequest extends FormRequest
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
        $registration = $this->route('childRegistration');
        abort_unless($registration instanceof ChildRegistration, 404);

        $priorVaccinations = $registration->priorVaccinations()
            ->get(['registration_vaccination_id']);

        if ($priorVaccinations->isEmpty()) {
            return [];
        }

        $rules = [
            'confirm_previous_vaccinations' => ['required', 'accepted'],
            'verified_dose_dates' => ['required', 'array'],
        ];

        foreach ($priorVaccinations as $vaccination) {
            $rules['verified_dose_dates.'.$vaccination->getKey()] = [
                'required',
                'date',
                'before_or_equal:today',
                'after_or_equal:'.$registration->date_of_birth->toDateString(),
            ];
        }

        return $rules;
    }
}
