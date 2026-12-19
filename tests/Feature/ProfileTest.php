<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\District;
use App\Models\Permission;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk()
            ->assertDontSee('name="address_line_1"', false)
            ->assertDontSee('name="address_line_2"', false)
            ->assertSee('name="address_detail"', false)
            ->assertDontSee('name="building_name"', false)
            ->assertDontSee('name="unit_number"', false)
            ->assertDontSee('name="postal_code"', false)
            ->assertDontSee('name="landmark"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('type="text"', false)
            ->assertDontSee('name="phone" readonly', false)
            ->assertDontSee('name="phone" disabled', false);
    }

    public function test_profile_address_can_be_saved_without_address_lines(): void
    {
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $state = State::create([
            'country_id' => $country->id,
            'source_id' => 'profile-address-state',
            'name' => 'Profile Address State',
        ]);
        $district = District::create([
            'state_id' => $state->id,
            'source_id' => 'profile-address-district',
            'name' => 'Profile Address District',
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'source_id' => 'profile-address-township',
            'name' => 'Profile Address Township',
        ]);
        $ward = $township->wards()->create([
            'source_id' => 'profile-address-ward',
            'name' => 'Profile Address Ward',
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('addresses.store'), [
                'country_id' => $country->id,
                'state_id' => $state->id,
                'district_id' => $district->id,
                'township_id' => $township->id,
                'ward_id' => $ward->id,
                'address_detail' => 'House 12, Main Street, near clinic',
                'is_default' => true,
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('addresses', [
            'addressable_type' => User::class,
            'addressable_id' => $user->id,
            'ward_id' => $ward->id,
        ]);
        $this->assertDatabaseHas('user_addresses', [
            'user_id' => $user->id,
            'ward_id' => $ward->id,
            'address_detail' => 'House 12, Main Street, near clinic',
            'is_primary' => true,
            'is_active' => true,
        ]);

        $address = $user->addresses()->firstOrFail();
        $this->actingAs($user)
            ->put(route('addresses.update', $address), [
                'country_id' => $country->id,
                'state_id' => $state->id,
                'district_id' => $district->id,
                'township_id' => $township->id,
                'ward_id' => $ward->id,
                'address_detail' => 'Updated house detail',
                'is_default' => true,
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('user_addresses', [
            'user_id' => $user->id,
            'ward_id' => $ward->id,
            'address_detail' => 'Updated house detail',
            'is_primary' => true,
            'is_active' => true,
        ]);

        $this->get(route('addresses.index'))
            ->assertOk()
            ->assertSee('Updated house detail')
            ->assertSee('Profile Address Ward');
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'phone' => '09123456789',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertSame('09123456789', $user->phone);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_profile_image_can_be_uploaded_replaced_and_removed(): void
    {
        Storage::fake('private');
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user)
            ->post(route('profile.image.update'), [
                'image' => UploadedFile::fake()->image('avatar.jpg', 300, 300),
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'profile-image-updated');

        $firstPath = $user->fresh()->profileImage()->url;
        Storage::disk('private')->assertExists($firstPath);
        $this->get(route('profile.image', $user))->assertOk();
        $this->get(route('profile.image', $otherUser))->assertForbidden();

        $this->post(route('profile.image.update'), [
            'image' => UploadedFile::fake()->image('replacement.jpg', 300, 300),
        ])->assertRedirect(route('profile.edit'));

        $replacementPath = $user->fresh()->profileImage()->url;
        $this->assertNotSame($firstPath, $replacementPath);
        Storage::disk('private')->assertMissing($firstPath);
        Storage::disk('private')->assertExists($replacementPath);

        $this->actingAs($user)
            ->delete(route('profile.image.delete'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'profile-image-removed');

        $this->assertNull($user->fresh()->profileImage());
        Storage::disk('private')->assertMissing($replacementPath);
    }

    public function test_profile_image_upload_rejects_files_over_the_product_limit(): void
    {
        Storage::fake('private');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->post(route('profile.image.update'), [
                'image' => UploadedFile::fake()->image('oversized.jpg')->size(2049),
            ])
            ->assertSessionHasErrors('image');

        $this->assertNull($user->fresh()->profileImage());
    }

    public function test_regular_users_cannot_edit_another_users_administrative_record(): void
    {
        $actor = User::factory()->create();
        $otherUser = User::factory()->create();
        Role::create(['name' => 'super-admin', 'guard_name' => 'web']);

        $this->actingAs($actor)
            ->get($this->roleRoute('role.users.edit', 'super-admin', ['user' => $otherUser]))
            ->assertForbidden();

        $this->put($this->roleRoute('role.users.update', 'super-admin', ['user' => $otherUser]), [
            'name' => 'Changed Without Access',
            'email' => $otherUser->email,
        ])->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $otherUser->id,
            'first_name' => $otherUser->first_name,
            'last_name' => $otherUser->last_name,
        ]);
    }

    public function test_profile_update_ignores_attempts_to_change_roles_permissions_or_another_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $manageUsers = Permission::create(['name' => 'manage users', 'guard_name' => 'web']);
        $adminRole = Role::create(['name' => 'user-administrator', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($manageUsers);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Updated Profile',
                'email' => $user->email,
                'user_id' => $otherUser->id,
                'roles' => [$adminRole->id],
                'permissions' => [$manageUsers->id],
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Updated Profile', $user->fresh()->name);
        $this->assertFalse($user->fresh()->hasRole($adminRole));
        $this->assertFalse($user->fresh()->hasPermissionTo($manageUsers));
        $this->assertNotSame('Updated Profile', $otherUser->fresh()->name);
    }
}
