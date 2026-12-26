<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;

class CampaignAssignmentEndRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Campaign::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'ended_at' => ['nullable', 'date'],
            'ending_reason' => ['nullable', 'string', 'max:5000'],
            'confirm_ending' => ['required', 'accepted'],
        ];
    }
}
