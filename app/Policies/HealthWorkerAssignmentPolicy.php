<?php

namespace App\Policies;

use App\Models\User;

class HealthWorkerAssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage master data');
    }

    public function viewWorker(User $user, User $worker): bool
    {
        return $user->can('manage master data');
    }

    public function updateStatus(User $user, User $worker): bool
    {
        return $user->can('manage master data');
    }

    public function create(User $user): bool
    {
        return $user->can('manage master data');
    }

    public function assign(User $user): bool
    {
        return $user->can('manage master data');
    }

    public function export(User $user): bool
    {
        return $user->can('manage master data');
    }
}
