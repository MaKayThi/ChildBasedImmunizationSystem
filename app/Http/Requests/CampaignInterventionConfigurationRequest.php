<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampaignInterventionConfigurationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Campaign::class) ?? false;
    }

    public function rules(): array
    {
        $isUpdate = $this->routeIs('role.campaigns.interventions.update');

        return [
            'intervention_id' => $isUpdate
                ? ['prohibited']
                : [
                    'required',
                    'integer',
                    Rule::exists('interventions', 'intervention_id')
                        ->where('is_active', true),
                ],
            'assessment_required' => ['required', 'boolean'],
            'resource_required' => ['required', 'boolean'],
            'recording_mode' => [
                'required',
                Rule::in(['individual', 'aggregate']),
            ],
            'protocol_reference' => ['nullable', 'string', 'max:255'],
            'protocol_version' => ['nullable', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
