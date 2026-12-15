<?php

namespace App\Policies;

use App\Models\Child;
use App\Models\User;
use App\Support\ParentPortalAccess;
use Illuminate\Auth\Access\Response;

class ParentPortalPolicy
{
    public function view(User $user): bool
    {
        return ParentPortalAccess::isParentGuardian($user);
    }

    public function viewChild(User $user, Child $child): Response
    {
        if (! $this->view($user)) {
            return Response::deny();
        }

        return $child->guardian()
            ->where('user_id', $user->getKey())
            ->exists()
                ? Response::allow()
                : Response::denyAsNotFound();
    }
}
