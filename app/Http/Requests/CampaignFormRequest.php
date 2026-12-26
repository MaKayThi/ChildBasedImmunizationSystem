<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampaignFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Campaign::class) ?? false;
    }

    public function rules(): array
    {
        $isUpdate = $this->routeIs('role.campaigns.update');
        $diseaseRule = Rule::exists('diseases', 'disease_id');

        if (! $isUpdate) {
            $diseaseRule->where('is_active', true);
        }

        return [
            'campaign_code' => $isUpdate
                ? ['prohibited']
                : ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:200'],
            'campaign_type' => [
                'required',
                Rule::in(['preventive', 'outbreak_response']),
            ],
            'disease_id' => ['required', 'integer', $diseaseRule],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'description' => ['nullable', 'string'],
            'status_value_id' => ['prohibited'],
        ];
    }
}
