<?php

namespace App\Policies;

use App\Models\User;

class ImmunizationMonitoringPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage master data');
    }
}