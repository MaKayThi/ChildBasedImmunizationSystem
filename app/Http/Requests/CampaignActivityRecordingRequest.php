<?php

namespace App\Http\Requests;

use App\Models\CampaignAssignment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampaignActivityRecordingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', CampaignAssignment::class) ?? false;
    }

    public function rules(): array
    {
        $recordingType = $this->input('recording_type');

        return [
            'recording_type' => ['required', Rule::in(['individual', 'aggregate'])],
            'campaign_intervention_id' => ['required', 'integer', 'min:1'],
            'activity_notes' => ['nullable', 'string'],
            'participant_ref' => [
                'nullable',
                'string',
                'max:100',
                Rule::prohibitedIf($recordingType === 'aggregate'),
            ],
            'outcome_key' => [
                Rule::requiredIf($recordingType === 'individual'),
                'nullable',
                'string',
                'max:100',
                Rule::prohibitedIf($recordingType === 'aggregate'),
            ],
            'metric_key' => [
                Rule::requiredIf($recordingType === 'aggregate'),
                'nullable',
                'string',
                'max:100',
                Rule::prohibitedIf($recordingType === 'individual'),
            ],
            'category' => [
                'nullable',
                'string',
                'max:100',
                Rule::prohibitedIf($recordingType === 'individual'),
            ],
            'unit' => [
                'nullable',
                'string',
                'max:50',
                Rule::prohibitedIf($recordingType === 'individual'),
            ],
            'quantity' => [
                Rule::requiredIf($recordingType === 'aggregate'),
                'nullable',
                'integer',
                'min:0',
                'max:4294967295',
                Rule::prohibitedIf($recordingType === 'individual'),
            ],
        ];
    }
}
