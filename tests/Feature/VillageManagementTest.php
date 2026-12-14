<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\District;
use App\Models\Permission;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VillageManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_village_directory_lists_imported_locations_and_supports_search(): void
    {
        $manager = $this->createVillageManager();
        $ward = $this->createWard('Mingaladon Village', 'township-source');

        $this->actingAs($manager)
            ->get('/super-admin/villages?search=Mingaladon')
            ->assertOk()
            ->assertSee('Villages Management')
            ->assertSee('Mingaladon Village')
            ->assertDontSee('Village ID')
            ->assertDontSee('Addresses')
            ->assertSee('Village Directory');

        $this->get('/super-admin/villages?township_id='.$ward->township_id)
            ->assertOk()
            ->assertSee('Mingaladon Village');
    }

    public function test_village_manager_can_add_a_village_under_an_existing_township(): void
    {
        $manager = $this->createVillageManager();
        $township = $this->createTownship('Test Township');

        $this->actingAs($manager)
            ->get('/super-admin/villages/create')
            ->assertOk()
            ->assertDontSee('Local name')
            ->assertDontSee('Postal code');

        $this->actingAs($manager)
            ->post('/super-admin/villages', [
                'township_id' => $township->id,
                'name' => 'New Village',
                'name_local' => 'New Local Name',
                'postal_code' => '11111',
            ])
            ->assertRedirect('/super-admin/villages')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('wards', [
            'township_id' => $township->id,
            'name' => 'New Village',
            'name_local' => 'New Local Name',
            'postal_code' => '11111',
        ]);
    }

    public function test_village_management_requires_the_existing_master_data_permission(): void
    {
        $role = Role::create(['name' => 'village-viewer', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get('/village-viewer/villages')
            ->assertForbidden();
    }

    private function createVillageManager(): User
    {
        $permission = Permission::create(['name' => 'manage master data', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createWard(string $name, string $sourcePrefix = 'source'): Ward
    {
        $township = $this->createTownship($sourcePrefix.' township');

        return $township->wards()->create([
            'source_id' => $sourcePrefix.'-ward',
            'name' => $name,
        ]);
    }

    private function createTownship(string $name): Township
    {
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $state = State::create([
            'country_id' => $country->id,
            'source_id' => 'state-1',
            'name' => 'Test State',
        ]);
        $district = District::create([
            'state_id' => $state->id,
            'source_id' => 'district-1',
            'name' => 'Test District',
        ]);

        return Township::create([
            'district_id' => $district->id,
            'source_id' => 'township-'.uniqid(),
            'name' => $name,
        ]);
    }
}
