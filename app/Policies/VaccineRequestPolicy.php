<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VaccineRequest;

class VaccineRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage master data');
    }

    public function view(User $user, VaccineRequest $vaccineRequest): bool
    {
        return $user->can('manage master data');
    }

    public function export(User $user): bool
    {
        return $user->can('manage master data');
    }

    public function approve(User $user, VaccineRequest $vaccineRequest): bool
    {
        return $user->can('manage master data');
    }

    public function reject(User $user, VaccineRequest $vaccineRequest): bool
    {
        return $user->can('manage master data');
    }

    public function dispatch(User $user, VaccineRequest $vaccineRequest): bool
    {
        return $user->can('manage master data');
    }
}