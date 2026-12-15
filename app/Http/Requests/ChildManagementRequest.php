<?php

namespace App\Http\Requests;

use App\Models\ChildRegistration;
use App\Services\ChildManagementService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChildManagementRequest extends FormRequest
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
        $service = app(ChildManagementService::class);

        $wardIds = $service->activeWardIds(
            (int) $this->user()->getKey()
        );

        $tab = $this->input('tab', 'children');

        $allowedStatuses = $tab === 'children'
            ? ['up_to_date', 'due', 'overdue', 'manual_review']
            : [
                ChildRegistration::STATUS_PENDING,
                ChildRegistration::STATUS_CORRECTION_REQUESTED,
            ];

        return [
            'tab' => [
                'nullable',
                Rule::in(['pending', 'children']),
            ],

            'search' => [
                'nullable',
                'string',
                'max:100',
            ],

            'ward_id' => [
                'nullable',
                'integer',
                Rule::in($wardIds->all()),
            ],

            'status' => [
                'nullable',
                Rule::in($allowedStatuses),
            ],

            'gender_id' => [
                'nullable',
                'integer',
                Rule::exists('master_data_items', 'id'),
            ],

            'submitted_date' => [
                'nullable',
                'date',
            ],
        ];
    }

    
public function withValidator($validator): void
{
    $validator->after(function ($validator): void {
        if (
            $validator->errors()->has('gender_id')
            || ! $this->filled('gender_id')
        ) {
            return;
        }

        if (! app(ChildManagementService::class)
            ->isActiveGenderOption((int) $this->input('gender_id'))) {
            $validator->errors()->add(
                'gender_id',
                'Please select a valid active gender option.'
            );
        }
    });
}

}
