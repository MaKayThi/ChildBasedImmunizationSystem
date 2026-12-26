<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CampaignWardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Campaign::class) ?? false;
    }

    public function rules(): array
    {
        $townshipId = $this->input('township_id');

        return [
            'township_id' => ['required', 'integer', Rule::exists('townships', 'id')],
            'ward_id' => [
                'required',
                'integer',
                Rule::exists('wards', 'id')->where('township_id', $townshipId),
            ],
        ];
    }
}
