<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ChildRegistration;
use App\Models\Country;
use App\Models\District;
use App\Models\Guardian;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Notification;
use App\Models\Role;
use App\Models\SessionChild;
use App\Models\SessionVaccine;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\VaccinationRecord;
use App\Models\VaccinationSession;
use App\Models\VaccinationSchedule;
use App\Models\Vaccine;
use App\Models\VaccineStockBatch;
use App\Models\Ward;
use Database\Seeders\MasterDataCategorySeeder;
use Database\Seeders\MasterDataItemSeeder;
use App\Services\RegistrationService;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class ParentPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_role_dashboard_returns_to_the_public_homepage(): void
    {
        $role = Role::create(['name' => 'Parent / Guardian', 'guard_name' => 'web']);
        $parent = User::factory()->create(['email_verified_at' => now()]);
        $parent->assignRole($role);

        $this->assertSame(route('home'), AdminDashboardAccess::dashboardUrlFor($parent));

        $this->actingAs($parent)
            ->get(route('role.dashboard', ['roleSlug' => 'parent-guardian']))
            ->assertRedirect(route('home'));

        $this->get(route('parent.dashboard'))
            ->assertRedirect(route('home'));
    }

    public function test_parent_navigation_highlights_the_current_account_page(): void
    {
        $role = Role::create(['name' => 'Parent / Guardian', 'guard_name' => 'web']);
        $parent = User::factory()->create(['email_verified_at' => now()]);
        $parent->assignRole($role);

        $registrationPage = $this->actingAs($parent)
            ->get(route('child-registrations.create'))
            ->assertOk()
            ->assertDontSee('Vaccination Schedule')
            ->assertDontSee('Vaccination History');
        $this->assertMatchesRegularExpression(
            '/<a href="[^"]+" class="menu-link"\s+aria-current="page"\s*>Register New Child<\/a>/',
            $registrationPage->getContent()
        );
        $registrationPage->assertSee("activeSection: 'parent-account'", false);

        $childrenPage = $this->actingAs($parent)
            ->get(route('parent.children.index'))
            ->assertOk()
            ->assertDontSee('Vaccination Schedule')
            ->assertSee('Vaccination Sessions')
            ->assertSee(route('parent.vaccination-sessions.index'), false)
            ->assertDontSee('Vaccination History')
            ->assertSee('aria-label="Main navigation"', false);
        $this->assertMatchesRegularExpression(
            '/<a href="[^"]+" class="menu-link"\s+aria-current="page"\s*>My Children<\/a>/',
            $childrenPage->getContent()
        );

        $this->get(route('parent.vaccination-sessions.index'))
            ->assertOk()
            ->assertSee('Vaccination Sessions')
            ->assertSee(route('parent.vaccination-sessions.index'), false)
            ->assertSee('Immunization Schedule')
            ->assertSee('Health Education')
            ->assertSee('Vaccines')
            ->assertSee('About Us')
            ->assertSee('Contact')
            ->assertSee('aria-label="Main navigation"', false)
            ->assertSee("activeSection: 'vaccination-sessions'", false)
            ->assertDontSee('aria-label="Parent portal navigation"', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Vaccination Sessions')
            ->assertSee(route('parent.vaccination-sessions.index'), false);
    }

    public function test_child_age_uses_dob_and_village_is_hidden_from_parent_profiles(): void
    {
        $parent = User::factory()->create();
        $guardian = Guardian::create(['user_id' => $parent->id]);
        $child = Child::create([
            'guardian_id' => $guardian->guardian_id,
            'full_name' => 'Age Display Child',
            'date_of_birth' => today()->subYears(1)->subMonths(2)->subDays(3),
        ]);

        $this->actingAs($parent)
            ->get(route('parent.children.index'))
            ->assertOk()
            ->assertSee('1 year, 2 months, 3 days')
            ->assertDontSee('Village');

        $this->get(route('parent.children.show', ['child' => $child]))
            ->assertOk()
            ->assertSee('1 year, 2 months, 3 days old')
            ->assertDontSee('Village');
    }

    public function test_parent_profile_stays_in_the_public_landing_layout(): void
    {
        $role = Role::create(['name' => 'Parent / Guardian', 'guard_name' => 'web']);
        $parent = User::factory()->create(['email_verified_at' => now()]);
        $parent->assignRole($role);

        $this->assertSame(route('profile.edit'), AdminDashboardAccess::profileUrlFor($parent));

        $this->actingAs($parent)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('aria-label="Main navigation"', false)
            ->assertSee('My addresses')
            ->assertDontSee('Dashboard Overview');
    }

    public function test_parent_notifications_use_the_landing_navigation(): void
    {
        $role = Role::create(['name' => 'Parent / Guardian', 'guard_name' => 'web']);
        $parent = User::factory()->create(['email_verified_at' => now()]);
        $parent->assignRole($role);
        Notification::create([
            'user_id' => $parent->id,
            'title_snapshot' => 'Vaccination session reminder',
            'message_snapshot' => 'A session is scheduled in your ward.',
            'sent_at' => now(),
            'created_at' => now(),
        ]);

        $this->actingAs($parent)
            ->get(route('parent.notifications.index'))
            ->assertOk()
            ->assertSee('aria-label="Main navigation"', false)
            ->assertDontSee('aria-label="Parent portal navigation"', false)
            ->assertSee('aria-label="Notifications (1)"', false)
            ->assertSee('1 notification')
            ->assertSee('Vaccination session reminder')
            ->assertSee('A session is scheduled in your ward.')
            ->assertSee('Your notifications')
            ->assertSee('Notifications')
            ->assertDontSee('>Notifications</a>');

        Notification::query()->where('user_id', $parent->id)->delete();

        $this->get(route('parent.notifications.index'))
            ->assertOk()
            ->assertSee('All caught up')
            ->assertSee('0 notifications')
            ->assertSee('aria-label="Notifications (0)"', false);
    }

    public function test_parent_can_mark_only_their_own_notification_as_read(): void
    {
        $role = Role::create(['name' => 'Parent / Guardian', 'guard_name' => 'web']);
        $parent = User::factory()->create(['email_verified_at' => now()]);
        $parent->assignRole($role);
        $otherParent = User::factory()->create(['email_verified_at' => now()]);
        $otherParent->assignRole($role);
        $notification = Notification::create([
            'user_id' => $parent->id,
            'title_snapshot' => 'Read state test',
            'message_snapshot' => 'This notice belongs to one parent.',
            'sent_at' => now(),
            'created_at' => now(),
        ]);

        $this->actingAs($parent)
            ->get(route('parent.notifications.index'))
            ->assertOk()
            ->assertSee('aria-label="Notifications (1)"', false)
            ->assertSee('Mark as read');

        $this->patch(route('parent.notifications.read', ['notification' => $notification]))
            ->assertRedirect(route('parent.notifications.index'))
            ->assertSessionHas('success', 'Notification marked as read.');

        $this->assertNotNull($notification->fresh()->read_at);

        $this->get(route('parent.notifications.index'))
            ->assertOk()
            ->assertSee('aria-label="Notifications (0)"', false)
            ->assertSee('Read state test')
            ->assertSee('Read')
            ->assertDontSee('Mark as read');

        $this->actingAs($otherParent)
            ->patch(route('parent.notifications.read', ['notification' => $notification]))
            ->assertNotFound();
    }

    public function test_web_parent_registration_role_is_assigned_and_login_returns_to_homepage(): void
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
        ])->assertRedirect(route('home', absolute: false));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('child-registrations.create'), false)
            ->assertSee(route('parent.children.index'), false)
            ->assertDontSee(route('parent.schedules.index'), false)
            ->assertDontSee(route('parent.history.index'), false)
            ->assertDontSee('Parent Portal');
    }

    public function test_existing_parent_without_a_role_is_recognized_from_their_guardian_profile(): void
    {
        $parent = User::factory()->create();
        Guardian::create(['user_id' => $parent->id]);

        $this->assertSame(route('home'), AdminDashboardAccess::dashboardUrlFor($parent));
    }

    public function test_login_dashboard_respects_the_active_role_for_parent_with_multiple_roles(): void
    {
        $parentRole = Role::create(['name' => 'Parent / Guardian', 'guard_name' => 'web']);
        $otherRole = Role::create(['name' => 'Local Administrator', 'guard_name' => 'web']);
        $parent = User::factory()->create(['email_verified_at' => now()]);
        $parent->assignRole([$parentRole, $otherRole]);

        session(['active_role_id' => $otherRole->id]);

        $this->assertSame(
            route('role.dashboard', ['roleSlug' => 'local-administrator']),
            AdminDashboardAccess::dashboardUrlFor($parent)
        );

        $this->actingAs($parent)
            ->get(route('role.dashboard', ['roleSlug' => 'local-administrator']))
            ->assertOk();

        session(['active_role_id' => $parentRole->id]);
        $this->assertSame(route('home'), AdminDashboardAccess::dashboardUrlFor($parent));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('child-registrations.create'), false)
            ->assertSee(route('parent.children.index'), false)
            ->assertDontSee(route('parent.schedules.index'), false)
            ->assertDontSee(route('parent.history.index'), false)
            ->assertDontSee('Parent Portal');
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
                ->assertDontSee('Parent Portal')
                ->assertDontSee('Vaccination Sessions')
                ->assertDontSee('aria-label="Notifications (', false);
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
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('child-registrations.create'), false)
            ->assertSee(route('parent.children.index'), false)
            ->assertDontSee('Private Child')
            ->assertDontSee('Private parent update');

        $this->actingAs($parent)
            ->get(route('parent.children.index'))
            ->assertOk()
            ->assertSee('My Child')
            ->assertSee('aria-label="Main navigation"', false)
            ->assertDontSee('Private Child');

        $this->actingAs($parent)
            ->get(route('parent.children.show', ['child' => $child]))
            ->assertOk()
            ->assertSee('My Child')
            ->assertSee('Print Vaccination Card')
            ->assertSee('Age group')
            ->assertSee('Scheduled vaccination date')
            ->assertSee('Parent Vaccine')
            ->assertSee('aria-label="Main navigation"', false)
            ->assertSee('aria-current="page"', false);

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

    public function test_parent_sees_only_upcoming_sessions_in_their_latest_verified_ward(): void
    {
        $this->seedStatuses();
        [$olderWard, $currentWard, $otherWard] = $this->createWards('parent-sessions');
        $parent = $this->createParentUser();
        $ownChild = $this->createVerifiedChild(
            $parent,
            $olderWard,
            'Older Address Child',
            today()->subDays(30)
        );
        $ownCurrentChild = $this->createVerifiedChild(
            $parent,
            $currentWard,
            'My Session Child',
            today()
        );
        $otherParent = $this->createParentUser();
        $privateChild = $this->createVerifiedChild(
            $otherParent,
            $currentWard,
            'Private Family Child',
            today()
        );

        $vaccine = Vaccine::create([
            'vaccine_name' => 'Parent Session Vaccine',
            'is_active' => true,
        ]);
        VaccinationSchedule::create([
            'child_id' => $ownCurrentChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'due_date' => today()->addDays(5)->toDateString(),
        ]);
        VaccinationSchedule::create([
            'child_id' => $privateChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'due_date' => today()->addDays(5)->toDateString(),
        ]);

        $scheduledSession = $this->createSession(
            $currentWard,
            $vaccine,
            'planned',
            'Quarter Immunization Day',
            today()->addDays(10)
        );
        $publishedSession = $this->createSession(
            $currentWard,
            $vaccine,
            'published',
            'Published Outreach Session',
            today()->addDays(20)
        );
        $foreignSession = $this->createSession(
            $otherWard,
            $vaccine,
            'planned',
            'Other Ward Session',
            today()->addDays(8)
        );
        $oldAddressSession = $this->createSession(
            $olderWard,
            $vaccine,
            'planned',
            'Old Ward Session',
            today()->addDays(8)
        );
        $cancelledSession = $this->createSession(
            $currentWard,
            $vaccine,
            'cancelled',
            'Cancelled Session',
            today()->addDays(8)
        );
        $unpublishedSession = $this->createSession(
            $currentWard,
            $vaccine,
            'draft',
            'Unpublished Session',
            today()->addDays(8)
        );
        $pastSession = $this->createSession(
            $currentWard,
            $vaccine,
            'planned',
            'Past Session',
            today()->subDay()
        );
        SessionChild::create([
            'session_id' => $scheduledSession->session_id,
            'child_id' => $privateChild->child_id,
        ]);

        $this->actingAs($parent)
            ->get(route('parent.vaccination-sessions.index', [
                'ward_id' => $otherWard->id,
            ]))
            ->assertOk()
            ->assertSee('Quarter Immunization Day')
            ->assertSee('Published Outreach Session')
            ->assertSee($currentWard->name)
            ->assertSee('Parent Session Township')
            ->assertSee('9:00 AM')
            ->assertSee('12:00 PM')
            ->assertSee('Parent Session Vaccine')
            ->assertSee('My Session Child')
            ->assertSee('Dose 1')
            ->assertDontSee('Other Ward Session')
            ->assertDontSee('Old Ward Session')
            ->assertDontSee('Cancelled Session')
            ->assertDontSee('Unpublished Session')
            ->assertDontSee('Past Session')
            ->assertDontSee('Private Family Child')
            ->assertDontSee('Older Address Child')
            ->assertDontSee('Internal Health Worker Note')
            ->assertDontSee('Stock quantity');

        $this->assertNotNull($foreignSession);
        $this->assertNotNull($cancelledSession);
        $this->assertNotNull($unpublishedSession);
        $this->assertNotNull($pastSession);
        $this->assertNotNull($oldAddressSession);
        $this->assertNotNull($ownChild);
    }

    public function test_parent_with_only_a_profile_address_is_prompted_to_verify_their_ward(): void
    {
        $this->seedStatuses();
        [$ward] = $this->createWards('parent-no-verified-address');
        $parent = $this->createParentUser();
        $ward->loadMissing('township.district.state');
        $parent->addresses()->create([
            'country_id' => $ward->township->district->state->country_id,
            'state_id' => $ward->township->district->state_id,
            'district_id' => $ward->township->district_id,
            'township_id' => $ward->township_id,
            'ward_id' => $ward->id,
            'is_default' => true,
        ]);
        $vaccine = Vaccine::create([
            'vaccine_name' => 'Unverified Address Vaccine',
            'is_active' => true,
        ]);
        $session = $this->createSession(
            $ward,
            $vaccine,
            'planned',
            'Must Not Be Visible Yet',
            today()->addWeek()
        );

        $this->actingAs($parent)
            ->get(route('parent.vaccination-sessions.index'))
            ->assertOk()
            ->assertSee('Verify your residential ward')
            ->assertSee('Saved profile addresses are not treated as verified.')
            ->assertSee(route('profile.edit'), false)
            ->assertDontSee('Must Not Be Visible Yet');

        $this->assertNotNull($session);
    }

    public function test_parent_cannot_post_attendance_or_vaccination_records(): void
    {
        $this->seedStatuses();
        [$ward] = $this->createWards('parent-read-only');
        $parent = $this->createParentUser();
        $child = $this->createVerifiedChild($parent, $ward, 'Read Only Child', today());
        $vaccine = Vaccine::create([
            'vaccine_name' => 'Read Only Vaccine',
            'is_active' => true,
        ]);
        $session = $this->createSession(
            $ward,
            $vaccine,
            'planned',
            'Read Only Session',
            today()
        );
        Role::query()->firstOrCreate([
            'name' => 'Health Worker',
            'guard_name' => 'web',
        ]);

        SessionChild::create([
            'session_id' => $session->session_id,
            'child_id' => $child->child_id,
        ]);

        $this->actingAs($parent)
            ->post(route('role.my-vaccination-sessions.attendance', [
                'roleSlug' => 'health-worker',
                'session' => $session,
            ]), [
                'attendance' => [],
            ])
            ->assertForbidden();

        $this->post(route('role.vaccination-records.store', [
            'roleSlug' => 'health-worker',
        ]), [
            'child_id' => $child->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
        ])->assertForbidden();

        $this->assertDatabaseCount('vaccination_records', 0);
        $this->assertDatabaseHas('session_children', [
            'session_child_id' => SessionChild::query()->value('session_child_id'),
            'attendance_status_value_id' => null,
        ]);
    }

    private function seedStatuses(): void
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);
    }

    private function createParentUser(): User
    {
        $role = Role::query()->firstOrCreate([
            'name' => 'Parent / Guardian',
            'guard_name' => 'web',
        ]);
        $parent = User::factory()->create(['email_verified_at' => now()]);
        $parent->assignRole($role);

        return $parent;
    }

    /**
     * @return array{Ward, Ward, Ward}
     */
    private function createWards(string $suffix): array
    {
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Parent Session Country '.$suffix,
        ]);
        $state = State::create([
            'country_id' => $country->id,
            'source_id' => $suffix.'-state',
            'name' => 'Parent Session State',
        ]);
        $district = District::create([
            'state_id' => $state->id,
            'source_id' => $suffix.'-district',
            'name' => 'Parent Session District',
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'source_id' => $suffix.'-township',
            'name' => 'Parent Session Township',
        ]);

        return [
            $township->wards()->create([
                'source_id' => $suffix.'-older-ward',
                'name' => 'Older Verified Ward',
            ]),
            $township->wards()->create([
                'source_id' => $suffix.'-current-ward',
                'name' => 'Current Verified Ward',
            ]),
            $township->wards()->create([
                'source_id' => $suffix.'-other-ward',
                'name' => 'Unrelated Ward',
            ]),
        ];
    }

    private function createVerifiedChild(
        User $parent,
        Ward $ward,
        string $name,
        \Illuminate\Support\Carbon $assignedAt
    ): Child {
        $guardian = Guardian::query()->firstOrCreate(
            ['user_id' => $parent->id],
            ['full_name' => $parent->name]
        );
        $child = Child::create([
            'guardian_id' => $guardian->guardian_id,
            'full_name' => $name,
            'date_of_birth' => today()->subMonths(8)->toDateString(),
        ]);
        ChildRegistration::create([
            'parent_user_id' => $parent->id,
            'ward_id' => $ward->id,
            'child_name' => $name,
            'date_of_birth' => $child->date_of_birth?->toDateString(),
            'status' => ChildRegistration::STATUS_VERIFIED,
            'child_id' => $child->child_id,
            'reviewed_at' => $assignedAt,
        ]);
        UserAddress::create([
            'user_id' => $parent->id,
            'ward_id' => $ward->id,
            'assigned_at' => $assignedAt->toDateString(),
            'is_primary' => false,
            'is_active' => true,
        ]);

        return $child;
    }

    private function createSession(
        Ward $ward,
        Vaccine $vaccine,
        string $status,
        string $name,
        \Illuminate\Support\Carbon $sessionDate
    ): VaccinationSession {
        $session = VaccinationSession::create([
            'created_by_user_id' => User::factory()->create()->id,
            'session_name' => $name,
            'session_date' => $sessionDate->toDateString(),
            'village_id' => $ward->id,
            'location' => 'Parent Session Clinic',
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
            'status_value_id' => $this->statusId($status),
            'session_type' => 'routine',
            'milestone_age_months' => 2,
            'notes' => 'Internal Health Worker Note; Stock quantity 17.',
        ]);
        SessionVaccine::create([
            'session_id' => $session->session_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'planned_quantity' => 10,
        ]);

        return $session;
    }

    private function statusId(string $key): int
    {
        $status = MasterDataItem::query()
            ->where('key', $key)
            ->whereHas('category', fn ($query) => $query->where('key', 'status'))
            ->first();

        if ($status) {
            return (int) $status->getKey();
        }

        $category = MasterDataCategory::query()
            ->where('key', 'status')
            ->firstOrFail();

        return (int) MasterDataItem::query()->create([
            'master_data_category_id' => $category->getKey(),
            'key' => $key,
            'value' => ucfirst($key),
            'label' => ucfirst($key),
            'is_active' => true,
            'sort_order' => 900,
        ])->getKey();
    }
}
