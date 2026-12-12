<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Ward;

class WardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage master data');
    }

    public function view(User $user, Ward $ward): bool
    {
        return $user->can('manage master data');
    }

    public function create(User $user): bool
    {
        return $user->can('manage master data');
    }

    public function export(User $user): bool
    {
        return $user->can('manage master data');
    }
}