<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VaccineRequest;
use Illuminate\Auth\Access\Response;

class MyVaccineRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole('Health Worker');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Health Worker');
    }

    public function view(User $user, VaccineRequest $vaccineRequest): bool|Response
    {
        if (
            ! $user->hasRole('Health Worker')
            || (int) $vaccineRequest->requested_by_user_id !== (int) $user->getKey()
        ) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    public function receive(User $user, VaccineRequest $vaccineRequest): bool|Response
    {
        if (
            ! $user->hasRole('Health Worker')
            || (int) $vaccineRequest->requested_by_user_id !== (int) $user->getKey()
        ) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }

    public function export(User $user): bool
    {
        return $user->hasRole('Health Worker');
    }
}
