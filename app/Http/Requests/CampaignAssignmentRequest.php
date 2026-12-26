<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampaignAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Campaign::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'campaign_ward_id' => [
                'required',
                'integer',
                Rule::exists('campaign_wards', 'campaign_ward_id')
                    ->where('campaign_id', (int) $this->route('campaign')),
            ],
            'health_worker_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('is_active', true),
            ],
            'assigned_at' => ['nullable', 'date'],
            'ending_reason' => ['nullable', 'string', 'max:5000'],
            'confirm_assignment' => ['required', 'accepted'],
        ];
    }
}
