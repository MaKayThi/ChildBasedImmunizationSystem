<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VaccineManagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage master data') ?? false;
    }

    public function rules(): array
    {
        // Inventory filters
        if ($this->routeIs('role.vaccines.index')) {
            return [
                'search' => ['nullable', 'string', 'max:100'],
                'status' => ['nullable', Rule::in(['low', 'expiring'])],
            ];
        }

        // Add new vaccine stock batch
        return [
            'vaccine_id' => [
                'required',
                'integer',
                Rule::exists('vaccines', 'vaccine_id')
                    ->where('is_active', true),
            ],
            'batch_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('vaccine_stock_batches', 'batch_number')
                    ->where(fn ($query) => $query->where(
                        'vaccine_id',
                        $this->input('vaccine_id')
                    )),
            ],
            'manufacture_date' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],
            'expiry_date' => [
                'required',
                'date',
                'after:today',
                'after_or_equal:manufacture_date',
            ],
            'received_date' => [
                'required',
                'date',
                'before_or_equal:today',
                'after_or_equal:manufacture_date',
                'before_or_equal:expiry_date',
            ],
            'quantity_on_hand' => [
                'required',
                'integer',
                'min:1',
                'max:2147483647',
            ],
            'minimum_stock_level' => [
                'nullable',
                'integer',
                'min:0',
                'max:2147483647',
            ],
        ];
    }
}
