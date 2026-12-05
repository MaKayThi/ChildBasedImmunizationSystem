<?php

namespace App\Support;

use App\Models\ChildRegistration;
use App\Models\Guardian;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Str;

final class ParentPortalAccess
{
    public static function isParentRole(Role $role): bool
    {
        return Str::startsWith(Str::slug($role->name), ['parent', 'guardian']);
    }

    public static function isParentGuardian(User $user): bool
    {
        $roles = $user->roles()
            ->where('guard_name', 'web')
            ->get(['roles.id', 'roles.name', 'roles.guard_name']);

        if ($roles->isNotEmpty()) {
            return $roles->contains(fn (Role $role): bool => self::isParentRole($role));
        }

        return Guardian::query()->where('user_id', $user->getKey())->exists()
            || ChildRegistration::query()->where('parent_user_id', $user->getKey())->exists();
    }

    public static function assignParentGuardianRole(User $user): void
    {
        $role = Role::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name', 'guard_name'])
            ->first(fn (Role $candidate): bool => self::isParentRole($candidate));

        $role ??= Role::firstOrCreate([
            'name' => 'Parent / Guardian',
            'guard_name' => 'web',
        ]);

        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }
    }
}
