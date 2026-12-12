<?php

namespace App\Policies;

use App\Models\Child;
use App\Models\ChildRegistration;
use App\Models\User;
use App\Services\ChildManagementService;
use Illuminate\Support\Str;

class ChildManagementPolicy
{
    public function __construct(
        private ChildManagementService $service
    ) {
    }

    public function viewAny(User $user): bool
    {
        return $this->isActiveHealthWorker();
    }

    public function create(User $user): bool
    {
        return $this->isActiveHealthWorker();
    }

    public function viewChild(User $user, Child $child): bool
    {
        if (! $this->isActiveHealthWorker()) {
            return false;
        }

        $wardIds = $this->service->activeWardIds(
            (int) $user->getKey()
        );

        return $this->service->childIsAssigned(
            (int) $child->getKey(),
            $wardIds
        );
    }

    public function viewRegistration(
        User $user,
        ChildRegistration $childRegistration
    ): bool {
        if (! $this->isActiveHealthWorker()) {
            return false;
        }

        $wardIds = $this->service->activeWardIds(
            (int) $user->getKey()
        );

        return $wardIds->contains(
            (int) $childRegistration->ward_id
        );
    }

    public function verify(
    User $user,
    ChildRegistration $childRegistration
): bool {
    return $childRegistration->status
            === ChildRegistration::STATUS_PENDING
        && $this->viewRegistration($user, $childRegistration);
}

public function requestCorrection(
    User $user,
    ChildRegistration $childRegistration
): bool {
    return $childRegistration->status
            === ChildRegistration::STATUS_PENDING
        && $this->viewRegistration($user, $childRegistration);
}

    public function viewParentRegistration(
        User $user,
        ChildRegistration $childRegistration
    ): bool {
        return (int) $childRegistration->parent_user_id
            === (int) $user->getKey();
    }

    public function updateParentRegistration(
        User $user,
        ChildRegistration $childRegistration
    ): bool {
        return $this->viewParentRegistration(
            $user,
            $childRegistration
        ) && $childRegistration->status
            === ChildRegistration::STATUS_CORRECTION_REQUESTED;
    }

    private function isActiveHealthWorker(): bool
    {
        $activeRole = request()->attributes->get('activeRole');

        return $activeRole !== null
            && Str::slug($activeRole->name) === 'health-worker';
    }
}
