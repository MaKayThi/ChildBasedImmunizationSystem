<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LocalRbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LocalRbacSeederTest extends TestCase
{
    use RefreshDatabase;

    private const STARTER_PERMISSIONS = [
        'manage master data',
        'manage permissions',
        'manage roles',
        'manage system permissions',
        'manage users',
    ];

    public function test_local_seeder_is_repeatable_and_preserves_existing_account_data(): void
    {
        $this->seed(LocalRbacSeeder::class);

        $admin = User::query()
            ->where('email', 'admin.rbac1331@gmail.com')
            ->firstOrFail();

        $worker = User::query()
            ->where('email', 'healthworker.rbac1331@gmail.com')
            ->firstOrFail();

        $admin->forceFill([
            'password' => Hash::make('changed-local-password'),
        ])->save();

        $extraRole = Role::factory()->create([
            'name' => 'extra-local-role',
            'guard_name' => 'web',
        ]);

        $worker->assignRole($extraRole);

        $this->seed(LocalRbacSeeder::class);

        $this->assertSame(2, User::query()->count());
        $this->assertSame(3, Role::query()->count());
        $this->assertSame(5, Permission::query()->count());

        $this->assertTrue(
            Hash::check('changed-local-password', $admin->fresh()->password)
        );

        $this->assertTrue($worker->fresh()->hasRole($extraRole));
        $this->assertDatabaseMissing('users', ['email' => 'users.rbac1331@gmail.com']);
        $this->assertDatabaseMissing('users', ['email' => 'roles.rbac1331@gmail.com']);
        $this->assertDatabaseMissing('users', ['email' => 'permissions.rbac1331@gmail.com']);
        $this->assertDatabaseMissing('users', ['email' => 'member.rbac1331@gmail.com']);
    }

    public function test_database_seeder_does_not_seed_outside_local_or_testing(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->app->make(DatabaseSeeder::class)->run();

        $this->assertSame(0, User::query()->count());
        $this->assertSame(0, Role::query()->count());
        $this->assertSame(0, Permission::query()->count());
    }

    public function test_local_seeder_preserves_existing_user_role_assignment_and_updates_super_admin_permissions(): void
    {
        $manageUsers = Permission::create([
            'name' => 'manage users',
            'guard_name' => 'web',
        ]);

        $existingRole = Role::create([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);

        $existingRole->givePermissionTo($manageUsers);

        $existingUser = User::factory()->create([
            'email' => 'admin.rbac1331@gmail.com',
        ]);

        $this->seed(LocalRbacSeeder::class);

        $this->assertFalse($existingUser->fresh()->hasAnyRole());

        $actualPermissions = $existingRole->fresh()
            ->permissions
            ->pluck('name')
            ->sort()
            ->values()
            ->all();

        $this->assertSame(self::STARTER_PERMISSIONS, $actualPermissions);
    }

    public function test_local_seeder_assigns_the_health_worker_sample_to_an_existing_role(): void
    {
        $role = Role::create([
            'name' => 'Health Worker',
            'guard_name' => 'web',
        ]);

        $this->seed(LocalRbacSeeder::class);

        $worker = User::query()
            ->where('email', 'healthworker.rbac1331@gmail.com')
            ->firstOrFail();

        $this->assertTrue($worker->hasRole($role));
    }

    public function test_model_factories_create_role_permission_and_user_role_assignments(): void
    {
        $permission = Permission::factory()->create();

        $role = Role::factory()
            ->withPermissions($permission)
            ->create();

        $user = User::factory()
            ->withRoles($role)
            ->create();

        $this->assertTrue($role->hasPermissionTo($permission));
        $this->assertTrue($user->hasRole($role));
    }

    public function test_seeded_accounts_authenticate_and_land_in_their_role_appropriate_area(): void
    {
        $this->seed(LocalRbacSeeder::class);

        $accounts = [
            'admin.rbac1331@gmail.com' => [
                '/super-admin/dashboard',
                ['/super-admin/users', '/super-admin/roles', '/super-admin/permissions'],
                [],
            ],
        ];

        foreach ($accounts as $email => [$destination, $allowedRoutes, $deniedRoutes]) {
            $this->post(route('login'), [
                'email' => $email,
                'password' => LocalRbacSeeder::PASSWORD,
            ])->assertRedirect($destination);

            $this->assertAuthenticated();

            foreach ($allowedRoutes as $path) {
                $this->get($path)->assertOk();
            }

            foreach ($deniedRoutes as $path) {
                $this->get($path)->assertForbidden();
            }

            $this->post(route('logout'));

            $this->assertGuest();
        }
    }

    public function test_seeded_accounts_have_exact_role_and_permission_assignments(): void
    {
        $this->seed(LocalRbacSeeder::class);

        $expected = [
            'admin.rbac1331@gmail.com' => [
                'super-admin',
                self::STARTER_PERMISSIONS,
            ],
            'healthworker.rbac1331@gmail.com' => [
                'Health Worker',
                [],
            ],
        ];

        foreach ($expected as $email => [$expectedRole, $expectedPermissions]) {
            $user = User::query()
                ->where('email', $email)
                ->firstOrFail();

            $actualRoles = $user->getRoleNames()
                ->sort()
                ->values()
                ->all();

            $actualPermissions = $user->getAllPermissions()
                ->pluck('name')
                ->sort()
                ->values()
                ->all();

            sort($expectedPermissions);

            $this->assertSame(
                $expectedRole === null ? [] : [$expectedRole],
                $actualRoles,
                "Unexpected roles for {$email}"
            );

            $this->assertSame(
                $expectedPermissions,
                $actualPermissions,
                "Unexpected permissions for {$email}"
            );
        }
    }
}
