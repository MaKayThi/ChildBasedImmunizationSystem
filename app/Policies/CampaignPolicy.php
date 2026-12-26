<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\Role;
use App\Models\User;
use App\Support\ParentPortalAccess;
use Illuminate\Support\Str;

class CampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManageCampaigns($user);
    }

    public function view(User $user, Campaign $campaign): bool
    {
        return $this->canManageCampaigns($user);
    }

    public function create(User $user): bool
    {
        return $this->canManageCampaigns($user);
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return $this->canManageCampaigns($user);
    }

    private function canManageCampaigns(User $user): bool
    {
        if (ParentPortalAccess::isParentGuardian($user)) {
            return false;
        }

        $activeRole = request()->attributes->get('activeRole');

        if (
            $activeRole instanceof Role
            && (
                ParentPortalAccess::isParentRole($activeRole)
                || Str::slug($activeRole->name) === 'health-worker'
            )
        ) {
            return false;
        }

        return $user->can('manage master data');
    }
}
