<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VaccinationSchedule;

class MyImmunizationMonitoringPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('Health Worker');
    }

    public function export(User $user): bool
    {
        return $user->hasRole('Health Worker');
    }

    public function update(User $user, VaccinationSchedule $schedule): bool
    {
        return $user->hasRole('Health Worker');
    }
}
