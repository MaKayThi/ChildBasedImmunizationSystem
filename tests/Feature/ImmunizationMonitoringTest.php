<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Country;
use App\Models\District;
use App\Models\FollowUpLog;
use App\Models\Guardian;
use App\Models\HealthWorkerAssignment;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SessionChild;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Vaccine;
use App\Models\VaccinationRecord;
use App\Models\VaccinationSchedule;
use App\Models\VaccinationSession;
use App\Models\VaccineStockBatch;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImmunizationMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_worker_monitoring_is_limited_to_assigned_villages(): void
    {
        $role = Role::create(['name' => 'Health Worker', 'guard_name' => 'web']);
        $worker = User::factory()->create([
            'first_name' => 'Assigned',
            'last_name' => 'Worker',
            'email_verified_at' => now(),
        ]);
        $worker->assignRole($role);
        $otherWorker = User::factory()->create([
            'first_name' => 'Other',
            'last_name' => 'Worker',
        ]);
        $assignedWard = $this->createWard();
        $otherWard = $this->createWard('other');
        HealthWorkerAssignment::create([
            'health_worker_id' => $worker->id,
            'ward_id' => $assignedWard->id,
            'assigned_at' => today()->toDateString(),
            'is_active' => true,
        ]);

        $vaccine = Vaccine::create(['vaccine_name' => 'Scoped BCG', 'is_active' => true]);
        $assignedParent = User::factory()->create();
        $otherParent = User::factory()->create();
        $assignedGuardian = Guardian::create(['user_id' => $assignedParent->id, 'ward_id' => $assignedWard->id]);
        $otherGuardian = Guardian::create(['user_id' => $otherParent->id, 'ward_id' => $otherWard->id]);
        $vaccinatedChild = Child::create([
            'guardian_id' => $assignedGuardian->guardian_id,
            'full_name' => 'Assigned Child',
            'date_of_birth' => today()->subYears(2),
        ]);
        $unvaccinatedChild = Child::create([
            'guardian_id' => $assignedGuardian->guardian_id,
            'full_name' => 'Assigned Child Without Dose',
            'date_of_birth' => today()->subYears(1),
        ]);
        $outsideChild = Child::create([
            'guardian_id' => $otherGuardian->guardian_id,
            'full_name' => 'Outside Village Child',
            'date_of_birth' => today()->subYears(3),
        ]);
        $assignedSchedule = VaccinationSchedule::create([
            'child_id' => $vaccinatedChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 2,
            'due_date' => today()->addDays(45),
        ]);
        VaccinationSchedule::create([
            'child_id' => $outsideChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 2,
            'due_date' => today()->addDays(45),
        ]);
        $batch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => 'SCOPED-MONITOR-01',
            'expiry_date' => today()->addYear(),
        ]);
        foreach ([[$vaccinatedChild, $worker], [$outsideChild, $otherWorker]] as [$child, $administeredBy]) {
            VaccinationRecord::create([
                'child_id' => $child->child_id,
                'vaccine_id' => $vaccine->vaccine_id,
                'dose_number' => 1,
                'batch_id' => $batch->batch_id,
                'administered_at' => now(),
                'administered_by_user_id' => $administeredBy->id,
            ]);
        }

        VaccinationSession::create([
            'created_by_user_id' => $worker->id,
            'session_name' => 'Assigned Village Session',
            'session_date' => today(),
            'village_id' => $assignedWard->id,
        ]);
        VaccinationSession::create([
            'created_by_user_id' => $otherWorker->id,
            'session_name' => 'Other Village Session',
            'session_date' => today(),
            'village_id' => $otherWard->id,
        ]);
        FollowUpLog::create([
            'child_id' => $vaccinatedChild->child_id,
            'user_id' => $worker->id,
            'follow_up_date' => today()->subDay(),
            'next_follow_up_date' => today(),
        ]);
        FollowUpLog::create([
            'child_id' => $outsideChild->child_id,
            'user_id' => $otherWorker->id,
            'follow_up_date' => today()->subDay(),
            'next_follow_up_date' => today(),
        ]);

        $this->actingAs($worker)
            ->get(route('role.my-immunization-monitoring.index', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertSee('Immunization Monitoring')
            ->assertSee('Assigned Village')
            ->assertSee('Vaccination Schedule List')
            ->assertSee('SCH-'.str_pad((string) $assignedSchedule->schedule_id, 3, '0', STR_PAD_LEFT))
            ->assertSee('Assigned Child')
            ->assertSee('Scoped BCG')
            ->assertSee('Upcoming')
            ->assertSee('data-metric="upcoming" data-value="1"', false)
            ->assertSee('data-metric="follow-up" data-value="1"', false)
            ->assertDontSee('Other Village')
            ->assertDontSee('Outside Village Child')
            ->assertDontSee('Other Worker');

        $this->get(route('role.my-immunization-monitoring.index', [
            'roleSlug' => 'health-worker',
            'search' => 'CH-'.$vaccinatedChild->child_id,
            'tab' => 'upcoming',
        ]))->assertOk()->assertSee('Assigned Child')->assertDontSee('Outside Village Child');

        $this->get(route('role.my-immunization-monitoring.index', [
            'roleSlug' => 'health-worker',
            'tab' => 'defaulter-follow-up',
        ]))->assertOk()->assertSee('Assigned Child')->assertDontSee('Outside Village Child');

        $export = $this->get(route('role.my-immunization-monitoring.export', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->streamedContent();
        $this->assertStringContainsString('Assigned Child', $export);
        $this->assertStringNotContainsString('Outside Village Child', $export);

        $this->get(route('role.my-immunization-monitoring.edit', [
            'roleSlug' => 'health-worker',
            'schedule' => $assignedSchedule,
        ]))->assertOk()->assertSee('Edit Vaccination Schedule');

        $this->get(route('role.my-immunization-monitoring.edit', [
            'roleSlug' => 'health-worker',
            'schedule' => VaccinationSchedule::query()->where('child_id', $outsideChild->child_id)->firstOrFail(),
        ]))->assertNotFound();

        $this->put(route('role.my-immunization-monitoring.update', [
            'roleSlug' => 'health-worker',
            'schedule' => $assignedSchedule,
        ]), [
            'due_date' => today()->addDays(50)->toDateString(),
            'reminder_date' => today()->addDays(45)->toDateString(),
        ])->assertRedirect(route('role.my-immunization-monitoring.index', ['roleSlug' => 'health-worker']))
            ->assertSessionHas('success', 'Vaccination schedule updated successfully.');

        $this->assertSame(
            today()->addDays(50)->toDateString(),
            $assignedSchedule->refresh()->due_date->toDateString()
        );
    }

    public function test_monitoring_dashboard_shows_the_requested_sections_and_real_operational_data(): void
    {
        $manager = $this->createMonitoringManager();
        $guardianUser = User::factory()->create();
        $healthWorker = User::factory()->create([
            'first_name' => 'May',
            'last_name' => 'Thiri',
        ]);
        $ward = $this->createWard();
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $guardian = Guardian::create(['user_id' => $guardianUser->id]);
        $child = Child::create([
            'guardian_id' => $guardian->guardian_id,
            'full_name' => 'Mya Child',
            'date_of_birth' => today()->subMonths(6),
        ]);
        UserAddress::create([
            'user_id' => $guardianUser->id,
            'ward_id' => $ward->id,
            'assigned_at' => today()->subYear(),
            'is_primary' => true,
            'is_active' => true,
        ]);
        $batch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => 'BCG-MONITOR-01',
            'expiry_date' => today()->addYear(),
        ]);
        VaccinationRecord::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'batch_id' => $batch->batch_id,
            'administered_at' => now()->subDay(),
            'administered_by_user_id' => $healthWorker->id,
        ]);

        $session = VaccinationSession::create([
            'created_by_user_id' => $manager->id,
            'session_name' => 'Monthly Outreach',
            'session_date' => today()->subDay(),
            'village_id' => $ward->id,
            'created_at' => now()->subDay(),
        ]);
        SessionChild::create([
            'session_id' => $session->session_id,
            'child_id' => $child->child_id,
        ]);
        FollowUpLog::create([
            'child_id' => $child->child_id,
            'user_id' => $healthWorker->id,
            'follow_up_date' => today()->subDay(),
            'next_follow_up_date' => today()->addDays(7),
            'notes' => 'Check next dose',
        ]);

        $this->actingAs($manager)
            ->get(route('role.immunization-monitoring.index', ['roleSlug' => 'monitoring-admin']))
            ->assertOk()
            ->assertSee('Overview')
            ->assertSee('Village Monitoring')
            ->assertSee('Vaccination Coverage')
            ->assertSee('Session Monitoring')
            ->assertSee('Follow-up Monitoring')
            ->assertSee('Health Worker Activities')
            ->assertSee('Children with a Recorded Dose by Vaccine')
            ->assertSee('Up-to-date Coverage by Village')
            ->assertSee('Recent Sessions')
            ->assertSee('100%')
            ->assertSee('Monthly Outreach')
            ->assertDontSee('Mya Child')
            ->assertSee('May Thiri')
            ->assertSee('1 doses');
    }

    public function test_admin_dashboard_shows_aggregate_operational_overview_without_child_details(): void
    {
        $manager = $this->createMonitoringManager();
        $recentWorker = User::factory()->create([
            'first_name' => 'Recent',
            'last_name' => 'Worker',
        ]);
        $earlierWorker = User::factory()->create([
            'first_name' => 'Earlier',
            'last_name' => 'Worker',
        ]);
        $ward = $this->createWard();
        $guardian = Guardian::create([
            'user_id' => User::factory()->create()->id,
            'ward_id' => $ward->id,
        ]);
        $child = Child::create([
            'guardian_id' => $guardian->guardian_id,
            'full_name' => 'Private Child Name',
            'date_of_birth' => today()->subMonths(8),
        ]);
        $secondChild = Child::create([
            'guardian_id' => $guardian->guardian_id,
            'full_name' => 'Another Private Child',
            'date_of_birth' => today()->subMonths(10),
        ]);
        $category = MasterDataCategory::firstOrCreate(
            ['key' => 'status'],
            ['name' => 'Status']
        );
        $statuses = collect([
            'completed' => 'Completed',
            'planned' => 'Planned',
            'present' => 'Present',
            'absent' => 'Absent',
        ])->mapWithKeys(fn (string $label, string $key): array => [
            $key => MasterDataItem::firstOrCreate(
                [
                    'master_data_category_id' => $category->id,
                    'key' => $key,
                ],
                [
                    'value' => $label,
                    'label' => $label,
                    'is_active' => true,
                ]
            ),
        ]);

        $sessions = collect(range(0, 5))->map(function (int $daysAgo) use ($manager, $ward, $statuses) {
            return VaccinationSession::create([
                'created_by_user_id' => $manager->id,
                'session_name' => 'Dashboard Session '.$daysAgo,
                'session_date' => today()->subDays($daysAgo),
                'village_id' => $ward->id,
                'status_value_id' => ($daysAgo === 0 ? $statuses['completed'] : $statuses['planned'])->id,
            ]);
        });
        SessionChild::create([
            'session_id' => $sessions->first()->session_id,
            'child_id' => $child->child_id,
            'attendance_status_value_id' => $statuses['present']->id,
        ]);
        SessionChild::create([
            'session_id' => $sessions->first()->session_id,
            'child_id' => $secondChild->child_id,
            'attendance_status_value_id' => $statuses['absent']->id,
        ]);
        SessionChild::create([
            'session_id' => $sessions->get(1)->session_id,
            'child_id' => $child->child_id,
        ]);

        foreach ([
            today()->subDay(),
            today(),
            today()->addDays(3),
            today()->addDays(8),
        ] as $nextFollowUpDate) {
            FollowUpLog::create([
                'child_id' => $child->child_id,
                'user_id' => $recentWorker->id,
                'follow_up_date' => today()->subDay(),
                'next_follow_up_date' => $nextFollowUpDate,
            ]);
        }

        $vaccine = Vaccine::create(['vaccine_name' => 'Dashboard BCG', 'is_active' => true]);
        $batch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => 'DASHBOARD-OVERVIEW-01',
            'expiry_date' => today()->addYear(),
        ]);
        foreach ([
            [$recentWorker, $child, 1, now(), $sessions->first()->session_id],
            [$recentWorker, $secondChild, 1, now()->subDay(), $sessions->first()->session_id],
            [$earlierWorker, $secondChild, 2, now()->subDays(5), $sessions->get(1)->session_id],
        ] as [$worker, $vaccinatedChild, $doseNumber, $administeredAt, $sessionId]) {
            VaccinationRecord::create([
                'child_id' => $vaccinatedChild->child_id,
                'vaccine_id' => $vaccine->vaccine_id,
                'dose_number' => $doseNumber,
                'session_id' => $sessionId,
                'batch_id' => $batch->batch_id,
                'administered_at' => $administeredAt,
                'administered_by_user_id' => $worker->id,
            ]);
        }

        $dashboard = $this->actingAs($manager)
            ->get(route('role.dashboard', ['roleSlug' => 'monitoring-admin']))
            ->assertOk()
            ->assertSee('Recent Sessions')
            ->assertSee('Dashboard Session 0')
            ->assertSee('Completed')
            ->assertSee('Attendance')
            ->assertSee('1 attended')
            ->assertSee('1 not attended')
            ->assertSee('Doses recorded')
            ->assertSee('2 doses')
            ->assertSee('Available after completion')
            ->assertSee('Follow-up Overview')
            ->assertSee('Overdue')
            ->assertSee('Due Today')
            ->assertSee('Next 7 Days')
            ->assertSee('Later')
            ->assertSee('Recent Worker')
            ->assertSee('Earlier Worker')
            ->assertSeeInOrder(['Recent Worker', '2 doses', 'Earlier Worker', '1 doses'])
            ->assertDontSee('Dashboard Session 5')
            ->assertDontSee('Private Child Name')
            ->assertDontSee('Another Private Child')
            ->assertDontSee('Account status overview')
            ->assertDontSee('Administrative activity')
            ->assertDontSee('Quick actions');

        $dashboard->assertSeeInOrder([
            'Overdue',
            '1',
            'Due Today',
            '1',
            'Next 7 Days',
            '1',
            'Later',
            '1',
        ]);
        $dashboard->assertSee('>2</td>', false)
            ->assertSee('>1</td>', false);
        $dashboard->assertDontSee(
            'href="'.route('role.immunization-monitoring.index', ['roleSlug' => 'monitoring-admin']).'"',
            false
        )->assertDontSee('Immunization Monitoring');

        $this->get(route('role.immunization-monitoring.index', ['roleSlug' => 'monitoring-admin']))
            ->assertOk()
            ->assertSee('Immunization Monitoring');
    }

    public function test_health_worker_can_set_and_audit_a_manually_reviewed_catch_up_date(): void
    {
        $role = Role::create(['name' => 'Health Worker', 'guard_name' => 'web']);
        $worker = User::factory()->create(['email_verified_at' => now()]);
        $worker->assignRole($role);
        $ward = $this->createWard();
        HealthWorkerAssignment::create([
            'health_worker_id' => $worker->id,
            'ward_id' => $ward->id,
            'assigned_at' => today()->toDateString(),
            'is_active' => true,
        ]);
        $parent = User::factory()->create();
        $guardian = Guardian::create(['user_id' => $parent->id, 'ward_id' => $ward->id]);
        $child = Child::create([
            'guardian_id' => $guardian->guardian_id,
            'full_name' => 'Manual Review Child',
            'date_of_birth' => today()->subMonths(5),
        ]);
        $vaccine = Vaccine::create(['vaccine_name' => 'Manual Review Vaccine', 'is_active' => true]);
        $schedule = VaccinationSchedule::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 2,
            'requires_manual_review' => true,
            'review_reason' => 'Approved timing guidance is incomplete.',
        ]);

        $this->actingAs($worker)
            ->get(route('role.my-immunization-monitoring.index', [
                'roleSlug' => 'health-worker',
                'tab' => 'manual-review',
            ]))
            ->assertOk()
            ->assertSee('Manual Review')
            ->assertSee('Manual Review Child')
            ->assertSee('Approved timing guidance is incomplete.');

        $this->actingAs($worker)
            ->get(route('role.my-immunization-monitoring.edit', [
                'roleSlug' => 'health-worker',
                'schedule' => $schedule,
            ]))
            ->assertOk()
            ->assertSee('A date is required to complete the manual review.');

        $this->actingAs($worker)
            ->put(route('role.my-immunization-monitoring.update', [
                'roleSlug' => 'health-worker',
                'schedule' => $schedule,
            ]), [
                'due_date' => today()->addDays(14)->toDateString(),
            ])
            ->assertRedirect(route('role.my-immunization-monitoring.index', ['roleSlug' => 'health-worker']))
            ->assertSessionHas('success', 'Vaccination schedule updated successfully.');

        $this->assertDatabaseHas('vaccination_schedules', [
            'schedule_id' => $schedule->schedule_id,
            'requires_manual_review' => false,
            'review_reason' => 'Approved timing guidance is incomplete.',
            'manual_reviewed_by_user_id' => $worker->id,
        ]);
        $reviewedSchedule = $schedule->fresh();
        $this->assertSame(today()->addDays(14)->toDateString(), $reviewedSchedule->due_date->toDateString());
        $this->assertNotNull($reviewedSchedule->manual_reviewed_at);
    }

    public function test_monitoring_coverage_bars_reflect_the_coverage_percentage(): void
    {
        $manager = $this->createMonitoringManager();
        $ward = $this->createWard();
        $vaccine = Vaccine::create([
            'vaccine_name' => 'Partial Coverage BCG',
            'is_active' => true,
        ]);
        $children = collect(range(1, 2))->map(function (int $number) use ($ward): Child {
            $parent = User::factory()->create();
            $guardian = Guardian::create([
                'user_id' => $parent->id,
                'ward_id' => $ward->id,
            ]);

            return Child::create([
                'guardian_id' => $guardian->guardian_id,
                'full_name' => 'Coverage Child '.$number,
                'date_of_birth' => today()->subYears(2),
            ]);
        });
        $batch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => 'PARTIAL-COVERAGE-01',
            'expiry_date' => today()->addYear(),
        ]);
        foreach ($children as $child) {
            VaccinationSchedule::create([
                'child_id' => $child->child_id,
                'vaccine_id' => $vaccine->vaccine_id,
                'dose_number' => 1,
                'due_date' => today()->subDay()->toDateString(),
            ]);
        }
        VaccinationRecord::create([
            'child_id' => $children->first()->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'batch_id' => $batch->batch_id,
            'administered_at' => now(),
            'administered_by_user_id' => $manager->id,
        ]);

        $this->actingAs($manager)
            ->get(route('role.immunization-monitoring.index', [
                'roleSlug' => 'monitoring-admin',
            ]))
            ->assertOk()
            ->assertSee('1 / 2 children')
            ->assertSee('Up-to-date Coverage')
            ->assertSee('1 of 2 children with doses due')
            ->assertSee('aria-valuenow="50"', false)
            ->assertSee('style="width: 50%;"', false);
    }

    public function test_monitoring_dashboard_renders_empty_states_and_requires_monitoring_permission(): void
    {
        $manager = $this->createMonitoringManager();

        $this->actingAs($manager)
            ->get(route('role.immunization-monitoring.index', ['roleSlug' => 'monitoring-admin']))
            ->assertOk()
            ->assertSee('No active vaccines to chart')
            ->assertSee('No village coverage data yet')
            ->assertSee('No vaccination sessions yet');

        $role = Role::create(['name' => 'monitoring-viewer', 'guard_name' => 'web']);
        $viewer = User::factory()->create();
        $viewer->assignRole($role);

        $this->actingAs($viewer)
            ->get(route('role.immunization-monitoring.index', ['roleSlug' => 'monitoring-viewer']))
            ->assertForbidden();
    }

    private function createMonitoringManager(): User
    {
        $permission = Permission::create(['name' => 'manage master data', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'monitoring-admin', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $manager = User::factory()->create();
        $manager->assignRole($role);

        return $manager;
    }

    private function createWard(string $suffix = ''): Ward
    {
        $country = Country::create([
            'iso2' => $suffix === '' ? 'MM' : 'TH',
            'iso3' => $suffix === '' ? 'MMR' : 'THA',
            'name' => 'Monitoring Country '.$suffix,
        ]);
        $state = State::create([
            'country_id' => $country->id,
            'source_id' => 'monitor-state-'.$suffix,
            'name' => 'Monitor State '.$suffix,
        ]);
        $district = District::create([
            'state_id' => $state->id,
            'source_id' => 'monitor-district-'.$suffix,
            'name' => 'Monitor District '.$suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'source_id' => 'monitor-township-'.$suffix,
            'name' => 'Monitor Township '.$suffix,
        ]);

        return $township->wards()->create([
            'source_id' => 'monitor-village-'.$suffix,
            'name' => 'Monitor Village '.$suffix,
        ]);
    }
}
