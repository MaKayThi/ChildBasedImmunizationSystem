<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Guardian;
use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use App\Models\VaccinationRecord;
use App\Models\VaccinationSchedule;
use App\Models\Vaccine;
use App\Models\VaccineStockBatch;
use App\Services\RegistrationService;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class ParentPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_role_dashboard_opens_the_parent_portal(): void
    {
        $role = Role::create(['name' => 'Parent / Guardian', 'guard_name' => 'web']);
        $parent = User::factory()->create(['email_verified_at' => now()]);
        $parent->assignRole($role);

        $this->assertSame(route('parent.dashboard'), AdminDashboardAccess::dashboardUrlFor($parent));

        $this->actingAs($parent)
            ->get(route('role.dashboard', ['roleSlug' => 'parent-guardian']))
            ->assertRedirect(route('parent.dashboard'));
    }

    public function test_web_parent_registration_role_is_assigned_and_login_redirects_to_the_portal(): void
    {
        $email = 'new-parent@example.test';
        $otp = '123456';
        $registration = json_encode([
            'name' => 'New Parent',
            'email' => $email,
            'password' => Hash::make('password'),
            'otp_hash' => Hash::make($otp),
        ]);
        Redis::shouldReceive('get')
            ->once()
            ->with("register:web:{$email}")
            ->andReturn($registration);
        Redis::shouldReceive('incr')
            ->once()
            ->with("register:web:attempts:{$email}")
            ->andReturn(1);
        Redis::shouldReceive('expire')
            ->once()
            ->with("register:web:attempts:{$email}", 3600)
            ->andReturn(true);
        Redis::shouldReceive('del')->twice();

        $parent = app(RegistrationService::class)->verifyWebCode($email, $otp);
        $this->assertNotNull($parent);
        $this->assertTrue($parent->hasRole('Parent / Guardian'));

        $this->post(route('login'), [
            'email' => $parent->email,
            'password' => 'password',
        ])->assertRedirect(route('parent.dashboard', absolute: false));

        $this->get(route('home'))->assertOk()->assertSee('Parent Portal');
    }

    public function test_existing_parent_without_a_role_is_recognized_from_their_guardian_profile(): void
    {
        $parent = User::factory()->create();
        Guardian::create(['user_id' => $parent->id]);

        $this->assertSame(route('parent.dashboard'), AdminDashboardAccess::dashboardUrlFor($parent));
    }

    public function test_admin_and_health_worker_menus_do_not_show_parent_portal_links(): void
    {
        foreach (['Local Administrator', 'Health Worker'] as $roleName) {
            $role = Role::create(['name' => $roleName, 'guard_name' => 'web']);
            $user = User::factory()->create(['email_verified_at' => now()]);
            $user->assignRole($role);

            $this->actingAs($user)
                ->get(route('role.dashboard', ['roleSlug' => AdminDashboardAccess::slugFor($role)]))
                ->assertOk()
                ->assertDontSee('Parent Portal')
                ->assertDontSee('My children');
            $this->get(route('parent.dashboard'))->assertForbidden();

            $this->get(route('home'))
                ->assertOk()
                ->assertDontSee('Parent Portal');
        }
    }

    public function test_parent_portal_pages_only_show_the_signed_in_parents_children_and_updates(): void
    {
        $parent = User::factory()->create();
        $otherParent = User::factory()->create();
        $guardian = Guardian::create(['user_id' => $parent->id]);
        $otherGuardian = Guardian::create(['user_id' => $otherParent->id]);
        $child = Child::create([
            'guardian_id' => $guardian->guardian_id,
            'full_name' => 'My Child',
            'date_of_birth' => today()->subYears(2),
        ]);
        $otherChild = Child::create([
            'guardian_id' => $otherGuardian->guardian_id,
            'full_name' => 'Private Child',
            'date_of_birth' => today()->subYears(3),
        ]);
        $vaccine = Vaccine::create(['vaccine_name' => 'Parent Vaccine', 'is_active' => true]);
        $otherVaccine = Vaccine::create(['vaccine_name' => 'Private Vaccine', 'is_active' => true]);

        VaccinationSchedule::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'due_date' => today()->addDays(10),
        ]);
        VaccinationSchedule::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 2,
            'due_date' => today()->subDays(3),
        ]);
        VaccinationSchedule::create([
            'child_id' => $otherChild->child_id,
            'vaccine_id' => $otherVaccine->vaccine_id,
            'dose_number' => 1,
            'due_date' => today()->addDays(5),
        ]);

        $batch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => 'PARENT-PORTAL-01',
            'expiry_date' => today()->addYear(),
        ]);
        VaccinationRecord::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'batch_id' => $batch->batch_id,
            'administered_at' => now()->subMonth(),
            'administered_by_user_id' => $parent->id,
        ]);
        $otherBatch = VaccineStockBatch::create([
            'vaccine_id' => $otherVaccine->vaccine_id,
            'batch_number' => 'PRIVATE-PORTAL-01',
            'expiry_date' => today()->addYear(),
        ]);
        VaccinationRecord::create([
            'child_id' => $otherChild->child_id,
            'vaccine_id' => $otherVaccine->vaccine_id,
            'dose_number' => 1,
            'batch_id' => $otherBatch->batch_id,
            'administered_at' => now()->subMonth(),
            'administered_by_user_id' => $otherParent->id,
        ]);

        Notification::create([
            'user_id' => $parent->id,
            'guardian_id' => $guardian->guardian_id,
            'title_snapshot' => 'Your child has an upcoming dose',
            'message_snapshot' => 'Please review the vaccination schedule.',
            'sent_at' => now(),
            'created_at' => now(),
        ]);
        Notification::create([
            'user_id' => $otherParent->id,
            'guardian_id' => $otherGuardian->guardian_id,
            'title_snapshot' => 'Private parent update',
            'message_snapshot' => 'This message belongs to another parent.',
            'sent_at' => now(),
            'created_at' => now(),
        ]);

        $this->actingAs($parent)
            ->get(route('parent.dashboard'))
            ->assertOk()
            ->assertSee('Parent Dashboard')
            ->assertSee('My Child')
            ->assertSee('Upcoming Doses')
            ->assertSee('Overdue Doses')
            ->assertSee('Your child has an upcoming dose')
            ->assertDontSee('Private Child')
            ->assertDontSee('Private parent update');

        $this->actingAs($parent)
            ->get(route('parent.children.index'))
            ->assertOk()
            ->assertSee('My Child')
            ->assertDontSee('Private Child');

        $this->actingAs($parent)
            ->get(route('parent.schedules.index'))
            ->assertOk()
            ->assertSee('Parent Vaccine')
            ->assertDontSee('Private Vaccine')
            ->assertDontSee('Private Child');

        $this->actingAs($parent)
            ->get(route('parent.history.index'))
            ->assertOk()
            ->assertSee('Parent Vaccine')
            ->assertDontSee('Private Vaccine')
            ->assertDontSee('Private Child');

        $this->actingAs($parent)
            ->get(route('parent.notifications.index'))
            ->assertOk()
            ->assertSee('Your child has an upcoming dose')
            ->assertDontSee('Private parent update');

        $this->actingAs($parent)
            ->get(route('parent.children.show', ['child' => $otherChild]))
            ->assertNotFound();
    }
}
