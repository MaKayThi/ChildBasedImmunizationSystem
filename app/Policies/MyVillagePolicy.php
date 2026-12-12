<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Ward;
use Illuminate\Support\Str;

class MyVillagePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isActiveHealthWorker();
    }

    public function view(User $user, Ward $ward): bool
    {
        if (! $this->isActiveHealthWorker()) {
            return false;
        }

        return $ward->healthWorkerAssignments()
            ->where('health_worker_id', $user->getKey())
            ->where('is_active', true)
            ->whereNull('ended_at')
            ->exists();
    }

    private function isActiveHealthWorker(): bool
    {
        $activeRole = request()->attributes->get('activeRole');

        return $activeRole !== null
            && Str::slug($activeRole->name) === 'health-worker';
    }
}
