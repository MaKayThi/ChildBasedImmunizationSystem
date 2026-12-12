<?php

namespace App\Policies;

use App\Models\Child;
use App\Models\User;
use App\Services\VaccinationRecordService;
use Illuminate\Support\Str;

class VaccinationRecordPolicy
{
    public function __construct(
        private VaccinationRecordService $service
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->isActiveHealthWorker($user)
            && $this->service->activeWardIds((int) $user->getKey())->isNotEmpty();
    }

    public function create(User $user): bool
    {
        return $this->isActiveHealthWorker($user)
            && $this->service->activeWardIds((int) $user->getKey())->isNotEmpty();
    }

    public function createForChild(User $user, Child $child): bool
    {
        if (! $this->isActiveHealthWorker($user)) {
            return false;
        }

        $wardIds = $this->service->activeWardIds((int) $user->getKey());

        return $wardIds->isNotEmpty()
            && $this->service->childIsAssigned(
                (int) $child->getKey(),
                $wardIds
            );
    }

    private function isActiveHealthWorker(User $user): bool
    {
        $activeRole = request()->attributes->get('activeRole');

        return $activeRole !== null
            && Str::slug($activeRole->name) === 'health-worker';
    }
}