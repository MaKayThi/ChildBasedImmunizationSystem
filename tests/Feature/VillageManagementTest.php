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
            ->assertDontSee('Parent ward / village tract')
            ->assertDontSee('Village ID')
            ->assertDontSee('Addresses')
            ->assertSee('Village Directory');

        $this->get('/super-admin/villages?township_id='.$ward->township_id)
            ->assertOk()
            ->assertSee('Mingaladon Village');
    }

    public function test_village_manager_can_add_a_village_under_an_existing_ward_or_village_tract(): void
    {
        $manager = $this->createVillageManager();
        $township = $this->createTownship('Test Township');
        $parentArea = $township->wards()->create([
            'source_id' => 'parent-area-source',
            'name' => 'Existing Village Tract',
        ]);

        $this->actingAs($manager)
            ->get('/super-admin/villages/create')
            ->assertOk()
            ->assertSee('Type or choose a township')
            ->assertSee('Type or choose a ward / village tract')
            ->assertSee('list="township-options"', false)
            ->assertSee('list="parent-area-options"', false)
            ->assertSee('Ward / village tract')
            ->assertSee('Village name')
            ->assertDontSee('Local name')
            ->assertDontSee('Postal code');

        $this->get('/address-locations/townships/'.$township->id.'/wards')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $parentArea->id,
                'parent_ward_id' => null,
            ]);

        $this->actingAs($manager)
            ->post('/super-admin/villages', [
                'township_id' => $township->id,
                'parent_ward_id' => $parentArea->id,
                'name' => 'New Village',
                'name_local' => 'New Local Name',
                'postal_code' => '11111',
            ])
            ->assertRedirect('/super-admin/villages')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('wards', [
            'township_id' => $township->id,
            'parent_ward_id' => $parentArea->id,
            'name' => 'New Village',
            'name_local' => 'New Local Name',
            'postal_code' => '11111',
        ]);
    }

    public function test_village_manager_must_choose_a_parent_area(): void
    {
        $manager = $this->createVillageManager();
        $township = $this->createTownship('Test Township');

        $this->actingAs($manager)
            ->from('/super-admin/villages/create')
            ->post('/super-admin/villages', [
                'township_id' => $township->id,
                'name' => 'New Village',
            ])
            ->assertSessionHasErrors('parent_ward_id');

        $this->assertDatabaseMissing('wards', ['name' => 'New Village']);
    }

    public function test_village_parent_must_be_a_top_level_area_in_the_selected_township(): void
    {
        $manager = $this->createVillageManager();
        $township = $this->createTownship('Test Township');
        $otherTownship = $this->createTownship('Other Township');
        $parentArea = $township->wards()->create([
            'source_id' => 'parent-area-source',
            'name' => 'Existing Village Tract',
        ]);
        $childArea = $township->wards()->create([
            'source_id' => 'child-area-source',
            'parent_ward_id' => $parentArea->id,
            'name' => 'Existing Village',
        ]);

        $this->actingAs($manager)
            ->from('/super-admin/villages/create')
            ->post('/super-admin/villages', [
                'township_id' => $otherTownship->id,
                'parent_ward_id' => $parentArea->id,
                'name' => 'Invalid Village',
            ])
            ->assertSessionHasErrors('parent_ward_id');

        $this->post('/super-admin/villages', [
            'township_id' => $township->id,
            'parent_ward_id' => $childArea->id,
            'name' => 'Another Invalid Village',
        ])
            ->assertSessionHasErrors('parent_ward_id');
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
        $country = Country::firstOrCreate(['iso2' => 'MM'], [
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $state = State::create([
            'country_id' => $country->id,
            'source_id' => 'state-'.uniqid(),
            'name' => 'Test State',
        ]);
        $district = District::create([
            'state_id' => $state->id,
            'source_id' => 'district-'.uniqid(),
            'name' => 'Test District',
        ]);

        return Township::create([
            'district_id' => $district->id,
            'source_id' => 'township-'.uniqid(),
            'name' => $name,
        ]);
    }
}
