<?php

namespace App\Http\Requests;

use App\Models\Township;
use Illuminate\Validation\Rule;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class HealthWorkerAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage master data') ?? false;
    }

    public function rules(): array
{
    // Index and export filters
    if ($this->routeIs(
        'role.health-workers.index',
        'role.health-workers.export'
    )) {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'ward_id' => ['nullable', 'integer', 'exists:wards,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ];
    }

    // Create page: optional preselected Health Worker
    if ($this->routeIs('role.health-workers.create')) {
        return [
            'health_worker_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }

    if ($this->routeIs('role.health-workers.status')) {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }

    // Store assignment
    return [
        'health_worker_id' => ['required', 'integer', 'exists:users,id'],
        'township_id' => ['required', 'integer', 'exists:townships,id'],
        'ward_id' => ['required', 'integer', 'exists:wards,id'],
        'assigned_at' => ['required', 'date'],
    ];
}
    public function withValidator(Validator $validator): void
    {
        if (! $this->routeIs('role.health-workers.assignments.store')) {
    return;
    }
        $validator->after(function (Validator $validator): void {
            if ($this->filled('health_worker_id')) {
                $worker = User::query()->find($this->input('health_worker_id'));

                if (!$worker || !$worker->hasRole('Health Worker', 'web')) {
                    $validator->errors()->add('health_worker_id', 'Choose a user with the Health Worker role.');
                } elseif (! $worker->is_active) {
                    $validator->errors()->add('health_worker_id', 'Inactive health workers cannot be assigned.');
                }
            }

            if ($this->filled('township_id') && $this->filled('ward_id')) {
                if (Ward::query()->whereKey($this->input('ward_id'))->value('township_id') != $this->input('township_id')) {
                    $validator->errors()->add('ward_id', 'Choose a village in the selected township.');
                }
            }

            if ($this->filled('health_worker_id') && $this->filled('ward_id')
                && Ward::query()->whereKey($this->input('ward_id'))->exists()
                && User::query()->whereKey($this->input('health_worker_id'))
                    ->whereHas('activeHealthWorkerAssignments', fn ($query) => $query->where('ward_id', $this->input('ward_id')))
                    ->exists()) {
                $validator->errors()->add('ward_id', 'This health worker is already assigned to the selected village.');
            }
        });
    }
}
