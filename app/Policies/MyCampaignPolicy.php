<?php

namespace App\Policies;

use App\Models\CampaignAssignment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Str;

class MyCampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isActiveHealthWorker($user);
    }

    public function view(User $user, CampaignAssignment $assignment): bool
    {
        return $this->isActiveHealthWorker($user)
            && (int) $assignment->health_worker_id === (int) $user->getKey()
            && $assignment->ended_at === null
            && $assignment->status?->key === 'active';
    }

    public function recordActivity(User $user, CampaignAssignment $assignment): bool
    {
        return $this->view($user, $assignment);
    }

    private function isActiveHealthWorker(User $user): bool
    {
        $activeRole = request()->attributes->get('activeRole');

        return $user->is_active
            && $user->hasRole('Health Worker')
            && $activeRole instanceof Role
            && Str::slug($activeRole->name) === 'health-worker';
    }
}
