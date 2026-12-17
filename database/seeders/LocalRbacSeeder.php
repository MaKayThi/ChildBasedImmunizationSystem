<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LocalRbacSeeder extends Seeder
{
    public const PASSWORD = 'LocalOnly!2026';

    /**
     * Bootstrap permissions only. New module permissions are created from
     * the Permissions CRUD and must not be added to dashboard access code.
     */
    private const STARTER_PERMISSIONS = [
        'manage users',
        'manage roles',
        'manage permissions',
        'manage master data',
        'manage system permissions',
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $permissions = [];

        foreach (self::STARTER_PERMISSIONS as $name) {
            $permissions[$name] = Permission::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $roleDefinitions = [
            'super-admin' => self::STARTER_PERMISSIONS,
            'Health Worker' => [],
        ];
        $roles = [];
        $createdRoles = [];

        foreach ($roleDefinitions as $name => $permissionNames) {
            $role = Role::query()->firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);

            $createdRoles[$name] = $role->wasRecentlyCreated;

            if ($createdRoles[$name] || $name === 'super-admin') {
                foreach ($permissionNames as $permissionName) {
                    $role->givePermissionTo($permissions[$permissionName]);
                }
            }

            $roles[$name] = $role;
        }

        $accounts = [
            ['admin.rbac1331@gmail.com', 'Local', 'Administrator', 'super-admin'],
            ['healthworker.rbac1331@gmail.com', 'Health', 'Worker', 'Health Worker'],
        ];

        foreach ($accounts as [$email, $firstName, $lastName, $roleName]) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'password' => Hash::make(self::PASSWORD),
                    'email_verified_at' => now(),
                ]
            );

            if ($roleName !== null && $user->wasRecentlyCreated) {
                $user->assignRole($roles[$roleName]);
            }
        }
    }
}
