<?php

namespace App\Http\Requests;

use App\Models\MasterDataCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HealthEducationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage master data') ?? false;
    }

    public function rules(): array
    {
        // Article listing filters
        if ($this->routeIs('role.health-education.index')) {
            return [
                'search' => ['nullable', 'string', 'max:100'],

                'category_value_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('master_data_items', 'id')
                        ->where('is_active', true)
                        ->where(
                            'master_data_category_id',
                            MasterDataCategory::where(
                                'key',
                                'health-education-category'
                            )->value('id')
                        ),
                ],

                'status_value_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('master_data_items', 'id')
                        ->where('is_active', true)
                        ->where(
                            'master_data_category_id',
                            MasterDataCategory::where(
                                'key',
                                'status'
                            )->value('id')
                        ),
                ],
            ];
        }

        // Create and update articles
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],

            'category_value_id' => [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id')
                    ->where('is_active', true)
                    ->where(
                        'master_data_category_id',
                        MasterDataCategory::where(
                            'key',
                            'health-education-category'
                        )->value('id')
                    ),
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ];
    }
}
