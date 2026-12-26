<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampaignFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Campaign::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'campaign_type' => [
                'nullable',
                Rule::in(['preventive', 'outbreak_response']),
            ],
            'disease_id' => [
                'nullable',
                'integer',
                Rule::exists('diseases', 'disease_id'),
            ],
        ];
    }
}
