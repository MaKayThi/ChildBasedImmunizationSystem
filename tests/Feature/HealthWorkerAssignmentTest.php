<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\District;
use App\Models\HealthWorkerAssignment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthWorkerAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_assignment_directory_lists_health_workers_and_their_villages(): void
    {
        [$manager, $worker] = $this->createUsers();
        $ward = $this->createWard();
        HealthWorkerAssignment::create([
            'health_worker_id' => $worker->id,
            'ward_id' => $ward->id,
            'assigned_by_user_id' => $manager->id,
            'assigned_at' => today(),
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->get('/super-admin/health-workers?search=HW-'.str_pad((string) $worker->id, 6, '0', STR_PAD_LEFT))
            ->assertOk()
            ->assertSee('Health Workers Management')
            ->assertSee($worker->name)
            ->assertSee($ward->name)
            ->assertSee('Assigned Villages')
            ->assertDontSee('Phone')
            ->assertDontSee($worker->phone);

        $this->get('/super-admin/health-workers/'.$worker->id)
            ->assertOk()
            ->assertSee('Village Assignments')
            ->assertSee($ward->name);

        $this->get('/super-admin/health-workers/create?health_worker_id='.$worker->id)
            ->assertOk()
            ->assertSee('value="'.$worker->id.'" selected', false);
    }

    public function test_manager_can_assign_a_health_worker_to_a_village(): void
    {
        [$manager, $worker] = $this->createUsers();
        $ward = $this->createWard();

        $this->actingAs($manager)
            ->post('/super-admin/health-workers/assignments', [
                'health_worker_id' => $worker->id,
                'township_id' => $ward->township_id,
                'ward_id' => $ward->id,
                'assigned_at' => today()->toDateString(),
            ])
            ->assertRedirect('/super-admin/health-workers')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('health_worker_assignments', [
            'health_worker_id' => $worker->id,
            'ward_id' => $ward->id,
            'assigned_by_user_id' => $manager->id,
            'is_active' => true,
        ]);
    }

    public function test_manager_can_deactivate_and_reactivate_a_health_worker_from_details(): void
    {
        [$manager, $worker] = $this->createUsers();
        $workerUrl = '/super-admin/health-workers/'.$worker->id;

        $this->actingAs($manager)
            ->get($workerUrl)
            ->assertOk()
            ->assertSee('Deactivate Account');

        $this->patch($workerUrl.'/status', ['is_active' => false])
            ->assertRedirect($workerUrl)
            ->assertSessionHas('success', 'Health worker account deactivated.');

        $this->assertDatabaseHas('users', [
            'id' => $worker->id,
            'is_active' => false,
        ]);

        $this->get($workerUrl)
            ->assertOk()
            ->assertSee('Inactive')
            ->assertSee('Activate Account');

        $this->patch($workerUrl.'/status', ['is_active' => true])
            ->assertRedirect($workerUrl)
            ->assertSessionHas('success', 'Health worker account activated.');

        $this->assertDatabaseHas('users', [
            'id' => $worker->id,
            'is_active' => true,
        ]);
    }

    public function test_status_update_cannot_target_a_non_health_worker(): void
    {
        [$manager] = $this->createUsers();
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($manager)
            ->patch('/super-admin/health-workers/'.$user->id.'/status', ['is_active' => false])
            ->assertNotFound();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'is_active' => true,
        ]);
    }

    public function test_manager_cannot_assign_a_worker_to_a_village_in_another_township(): void
    {
        [$manager, $worker] = $this->createUsers();
        $ward = $this->createWard();
        $otherTownship = Township::create([
            'district_id' => $ward->township->district_id,
            'source_id' => 'other-township',
            'name' => 'Other Township',
        ]);

        $this->actingAs($manager)
            ->from('/super-admin/health-workers/create')
            ->post('/super-admin/health-workers/assignments', [
                'health_worker_id' => $worker->id,
                'township_id' => $otherTownship->id,
                'ward_id' => $ward->id,
                'assigned_at' => today()->toDateString(),
            ])
            ->assertRedirect('/super-admin/health-workers/create')
            ->assertSessionHasErrors('ward_id');

        $this->assertDatabaseCount('health_worker_assignments', 0);
    }

    public function test_manager_cannot_create_a_duplicate_active_assignment(): void
    {
        [$manager, $worker] = $this->createUsers();
        $ward = $this->createWard();
        HealthWorkerAssignment::create([
            'health_worker_id' => $worker->id,
            'ward_id' => $ward->id,
            'assigned_by_user_id' => $manager->id,
            'assigned_at' => today(),
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->from('/super-admin/health-workers/create')
            ->post('/super-admin/health-workers/assignments', [
                'health_worker_id' => $worker->id,
                'township_id' => $ward->township_id,
                'ward_id' => $ward->id,
                'assigned_at' => today()->toDateString(),
            ])
            ->assertRedirect('/super-admin/health-workers/create')
            ->assertSessionHasErrors('ward_id');

        $this->assertDatabaseCount('health_worker_assignments', 1);
    }

    public function test_assignment_management_requires_manage_master_data_permission(): void
    {
        $role = Role::create(['name' => 'limited-staff', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get('/limited-staff/health-workers')
            ->assertForbidden();
    }

    /**
     * @return array{User, User}
     */
    private function createUsers(): array
    {
        $permission = Permission::create(['name' => 'manage master data', 'guard_name' => 'web']);
        $managerRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $managerRole->givePermissionTo($permission);
        $workerRole = Role::create(['name' => 'health-worker', 'guard_name' => 'web']);

        $manager = User::factory()->create();
        $manager->assignRole($managerRole);

        $worker = User::factory()->create(['phone' => '09123456789']);
        $worker->assignRole($workerRole);

        return [$manager, $worker];
    }

    private function createWard(): Ward
    {
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $state = State::create([
            'country_id' => $country->id,
            'source_id' => 'test-state',
            'name' => 'Test State',
        ]);
        $district = District::create([
            'state_id' => $state->id,
            'source_id' => 'test-district',
            'name' => 'Test District',
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'source_id' => 'test-township',
            'name' => 'Test Township',
        ]);

        return $township->wards()->create([
            'source_id' => 'test-village',
            'name' => 'Test Village',
        ]);
    }
}
