<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VaccinationSession;

class MyVaccinationSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('Health Worker');
    }

    public function view(User $user, VaccinationSession $session): bool
    {
        return $user->hasRole('Health Worker');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Health Worker');
    }

    public function update(User $user, VaccinationSession $session): bool
    {
        return $user->hasRole('Health Worker');
    }
}
