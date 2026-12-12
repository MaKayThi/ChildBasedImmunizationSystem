<?php

namespace App\Policies;

use App\Models\User;

class HealthEducationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage master data');
    }

    public function view(User $user): bool
    {
        return $user->can('manage master data');
    }

    public function create(User $user): bool
    {
        return $user->can('manage master data');
    }

    public function update(User $user): bool
    {
        return $user->can('manage master data');
    }

    public function publish(User $user): bool
    {
        return $user->can('manage master data');
    }

    public function archive(User $user): bool
    {
        return $user->can('manage master data');
    }
}