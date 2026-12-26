<?php

namespace App\Http\Requests;

use App\Models\CampaignAssignment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CampaignAssessmentFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', CampaignAssignment::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'assessment_date' => ['required', 'date'],
            'assessment_method' => ['nullable', 'string', 'max:100'],
            'assessment_notes' => ['nullable', 'string'],
            'action' => ['required', Rule::in(['draft', 'submit'])],
            'estimates' => ['present', 'array'],
            'estimates.*.campaign_intervention_id' => [
                'required',
                'integer',
                'min:1',
                'distinct',
                Rule::exists('campaign_interventions', 'campaign_intervention_id')
                    ->where('is_active', true)
                    ->where('assessment_required', true),
            ],
            'estimates.*.estimated_target_count' => [
                'required_if:action,submit',
                'nullable',
                'integer',
                'min:0',
                'max:4294967295',
            ],
            'estimates.*.findings' => ['nullable', 'string'],
            'estimates.*.risk_details' => ['nullable', 'string'],
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $estimates = $this->input('estimates', []);

            if (! is_array($estimates)) {
                return;
            }

            foreach ($estimates as $index => $estimate) {
                if (! is_array($estimate) || filled($estimate['estimated_target_count'] ?? null)) {
                    continue;
                }

                if (
                    filled($estimate['findings'] ?? null)
                    || filled($estimate['risk_details'] ?? null)
                ) {
                    $validator->errors()->add(
                        "estimates.{$index}.estimated_target_count",
                        'Enter an estimate count to save findings or risk details.'
                    );
                }
            }
        });
    }
}
