<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\District;
use App\Models\Child;
use App\Models\FollowUpLog;
use App\Models\Guardian;
use App\Models\HealthWorkerAssignment;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\SessionChild;
use App\Models\SessionVaccine;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\VaccinationSession;
use App\Models\VaccinationSchedule;
use App\Models\Vaccine;
use App\Models\VaccineStock;
use App\Models\VaccineStockBatch;
use App\Models\Ward;
use Database\Seeders\MasterDataCategorySeeder;
use Database\Seeders\MasterDataItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyVaccinationSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_worker_sees_only_sessions_in_assigned_villages_and_can_export_them(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $visible = $this->createSession($worker, $assignedWard, $vaccine, 'Planned Session');
        $hidden = $this->createSession($worker, $otherWard, $vaccine, 'Other Village Session');

        $this->actingAs($worker)
            ->get(route('role.my-vaccination-sessions.index', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertSee('Vaccination Session List')
            ->assertSee('SES-'.str_pad((string) $visible->session_id, 3, '0', STR_PAD_LEFT))
            ->assertDontSee('SES-'.str_pad((string) $hidden->session_id, 3, '0', STR_PAD_LEFT));

        $this->get(route('role.my-vaccination-sessions.index', [
            'roleSlug' => 'health-worker',
            'search' => 'SES-'.$visible->session_id,
        ]))->assertOk()->assertSee('SES-'.str_pad((string) $visible->session_id, 3, '0', STR_PAD_LEFT));

        $response = $this->get(route('role.my-vaccination-sessions.export', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('SES-'.str_pad((string) $visible->session_id, 3, '0', STR_PAD_LEFT), $csv);
        $this->assertStringNotContainsString('SES-'.str_pad((string) $hidden->session_id, 3, '0', STR_PAD_LEFT), $csv);
        $this->assertDatabaseHas('vaccination_sessions', ['session_id' => $hidden->session_id]);
        $this->assertDatabaseHas('session_vaccines', ['session_id' => $visible->session_id, 'vaccine_id' => $vaccine->vaccine_id]);
    }

    public function test_health_worker_can_create_and_complete_a_session_in_an_assigned_village(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'OPV', 'is_active' => true]);

        $this->actingAs($worker)
            ->get(route('role.my-vaccination-sessions.create', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertSee('Create Vaccination Session')
            ->assertSee($assignedWard->name)
            ->assertDontSee($otherWard->name);

        $payload = [
            'session_name' => 'Community Immunization Day',
            'village_id' => $assignedWard->id,
            'location' => 'Village Health Center',
            'session_date' => today()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'vaccines' => [
                ['vaccine_id' => $vaccine->vaccine_id, 'planned_quantity' => 40],
            ],
            'notes' => 'Bring cold-chain equipment.',
        ];

        $this->post(route('role.my-vaccination-sessions.store', ['roleSlug' => 'health-worker']), $payload)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Vaccination session created successfully.');

        $session = VaccinationSession::query()->where('session_name', $payload['session_name'])->firstOrFail();
        $this->assertDatabaseHas('vaccination_sessions', [
            'session_id' => $session->session_id,
            'created_by_user_id' => $worker->id,
            'village_id' => $assignedWard->id,
            'location' => 'Village Health Center',
            'status_value_id' => $this->statusId('planned'),
        ]);
        $this->assertDatabaseHas('session_vaccines', [
            'session_id' => $session->session_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'planned_quantity' => 40,
        ]);

        $this->put(route('role.my-vaccination-sessions.update', [
            'roleSlug' => 'health-worker',
            'session' => $session,
        ]), $payload + ['status' => 'completed'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Vaccination session updated successfully.');

        $this->assertDatabaseHas('vaccination_sessions', [
            'session_id' => $session->session_id,
            'status_value_id' => $this->statusId('completed'),
        ]);
        $this->get(route('role.my-vaccination-sessions.show', [
            'roleSlug' => 'health-worker',
            'session' => $session,
        ]))->assertOk()->assertSee('Community Immunization Day')->assertSee('40 planned doses');
    }

    public function test_session_details_show_child_age_in_days_months_or_years(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $session = $this->createSession($worker, $assignedWard, $vaccine, 'Age Labels Session');

        foreach ([
            ['Newborn Child', today()->subDays(10)],
            ['Infant Child', today()->subMonths(5)],
            ['Older Child', today()->subYears(2)],
        ] as [$name, $dateOfBirth]) {
            $child = $this->createChild($assignedWard, $name);
            $child->date_of_birth = $dateOfBirth;
            $child->save();
            $session->children()->create(['child_id' => $child->child_id]);
        }

        $this->actingAs($worker)
            ->get(route('role.my-vaccination-sessions.show', [
                'roleSlug' => 'health-worker',
                'session' => $session,
            ]))
            ->assertOk()
            ->assertSee('10 days')
            ->assertSee('5 months')
            ->assertSee('2 years');
    }

    public function test_attendance_records_administered_doses_and_queues_absent_children_for_follow_up(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $session = $this->createSession($worker, $assignedWard, $vaccine, 'Attendance Session');
        $session->session_date = today();
        $session->save();

        $presentChild = $this->createChild($assignedWard, 'Present Child');
        $absentChild = $this->createChild($assignedWard, 'Absent Child');
        $presentSchedule = VaccinationSchedule::create([
            'child_id' => $presentChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'due_date' => today()->toDateString(),
        ]);
        VaccinationSchedule::create([
            'child_id' => $absentChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'due_date' => today()->toDateString(),
        ]);
        $batch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => 'SESSION-BCG-001',
            'received_date' => today()->toDateString(),
            'expiry_date' => today()->addYear()->toDateString(),
        ]);
        VaccineStock::create([
            'batch_id' => $batch->batch_id,
            'quantity_on_hand' => 2,
        ]);

        $presentRoster = SessionChild::create([
            'session_id' => $session->session_id,
            'child_id' => $presentChild->child_id,
        ]);
        $absentRoster = SessionChild::create([
            'session_id' => $session->session_id,
            'child_id' => $absentChild->child_id,
        ]);

        $presentPayload = [
            'attendance' => [
                $presentRoster->session_child_id => [
                    'status' => 'present',
                ],
            ],
        ];
        $absentPayload = [
            'attendance' => [
                $absentRoster->session_child_id => [
                    'status' => 'absent',
                ],
            ],
        ];

        $this->actingAs($worker)
            ->get(route('role.my-vaccination-sessions.show', [
                'roleSlug' => 'health-worker',
                'session' => $session,
            ]))
            ->assertOk()
            ->assertSee('Save Record')
            ->assertSee('Present Child')
            ->assertSee('Absent Child')
            ->assertSee('BCG · Dose 1')
            ->assertDontSee('schedule_ids');

        $this->actingAs($worker)
            ->post(route('role.my-vaccination-sessions.attendance', [
                'roleSlug' => 'health-worker',
                'session' => $session,
            ]), $presentPayload)
            ->assertRedirect(route('role.my-vaccination-sessions.show', [
                'roleSlug' => 'health-worker',
                'session' => $session,
            ]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Session attendance recorded successfully.');

        $this->assertDatabaseHas('session_children', [
            'session_child_id' => $presentRoster->session_child_id,
            'attendance_status_value_id' => $this->statusId('present'),
        ]);
        $this->assertDatabaseHas('session_children', [
            'session_child_id' => $absentRoster->session_child_id,
            'attendance_status_value_id' => null,
        ]);
        $this->assertDatabaseHas('vaccination_records', [
            'session_id' => $session->session_id,
            'child_id' => $presentChild->child_id,
            'schedule_id' => $presentSchedule->schedule_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'batch_id' => $batch->batch_id,
        ]);
        $this->assertDatabaseHas('vaccine_stock', [
            'batch_id' => $batch->batch_id,
            'quantity_on_hand' => 1,
        ]);
        $this->assertNotNull($presentSchedule->fresh()->completed_at);

        $this->assertDatabaseHas('vaccination_sessions', [
            'session_id' => $session->session_id,
            'status_value_id' => $this->statusId('planned'),
        ]);

        $this->actingAs($worker)
            ->post(route('role.my-vaccination-sessions.attendance', [
                'roleSlug' => 'health-worker',
                'session' => $session,
            ]), $absentPayload)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('session_children', [
            'session_child_id' => $absentRoster->session_child_id,
            'attendance_status_value_id' => $this->statusId('absent'),
        ]);
        $this->assertDatabaseHas('vaccination_sessions', [
            'session_id' => $session->session_id,
            'status_value_id' => $this->statusId('completed'),
        ]);

        $followUp = FollowUpLog::query()
            ->where('session_id', $session->session_id)
            ->where('child_id', $absentChild->child_id)
            ->firstOrFail();
        $this->assertSame(today()->toDateString(), $followUp->next_follow_up_date->toDateString());

        $this->actingAs($worker)
            ->get(route('role.vaccination-records.index', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertSee('Present Child')
            ->assertSee('BCG')
            ->assertDontSee('Absent Child');

        $this->actingAs($worker)
            ->get(route('role.my-immunization-monitoring.index', [
                'roleSlug' => 'health-worker',
                'tab' => 'defaulter-follow-up',
            ]))
            ->assertOk()
            ->assertSee('Absent Child')
            ->assertDontSee('Present Child');

        $this->assertDatabaseCount('vaccination_records', 1);
        $this->assertDatabaseCount('follow_up_logs', 1);
    }

    public function test_health_worker_can_preview_and_select_only_matching_incomplete_due_children(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'Penta', 'is_active' => true]);
        $sessionDate = today()->addDays(7)->toDateString();
        $dueChild = $this->createChild($assignedWard, 'Due Child');
        $futureChild = $this->createChild($assignedWard, 'Future Child');
        $completedChild = $this->createChild($assignedWard, 'Completed Child');
        $outsideChild = $this->createChild($otherWard, 'Outside Village Child');

        foreach ([
            [$dueChild, today()->addDays(3), null],
            [$futureChild, today()->addDays(8), null],
            [$completedChild, today()->addDays(2), now()],
            [$outsideChild, today()->addDays(2), null],
        ] as [$child, $dueDate, $completedAt]) {
            VaccinationSchedule::create([
                'child_id' => $child->child_id,
                'vaccine_id' => $vaccine->vaccine_id,
                'dose_number' => 1,
                'due_date' => $dueDate->toDateString(),
                'completed_at' => $completedAt,
            ]);
        }

        $this->actingAs($worker)
            ->getJson(route('role.my-vaccination-sessions.eligible-children', [
                'roleSlug' => 'health-worker',
                'village_id' => $assignedWard->id,
                'session_date' => $sessionDate,
                'vaccine_ids' => [$vaccine->vaccine_id],
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'children')
            ->assertJsonPath('children.0.name', 'Due Child')
            ->assertJsonPath('children.0.vaccines.0', 'Penta');

        $payload = [
            'session_name' => 'Penta Outreach',
            'village_id' => $assignedWard->id,
            'location' => 'Village Hall',
            'session_date' => $sessionDate,
            'start_time' => '09:00',
            'vaccines' => [
                ['vaccine_id' => $vaccine->vaccine_id, 'planned_quantity' => 20],
            ],
            'children' => [$dueChild->child_id],
        ];

        $this->actingAs($worker)
            ->post(route('role.my-vaccination-sessions.store', ['roleSlug' => 'health-worker']), $payload)
            ->assertSessionHasNoErrors();

        $session = VaccinationSession::query()->where('session_name', 'Penta Outreach')->firstOrFail();
        $this->assertDatabaseHas('session_children', [
            'session_id' => $session->session_id,
            'child_id' => $dueChild->child_id,
        ]);
        $this->assertDatabaseMissing('session_children', [
            'session_id' => $session->session_id,
            'child_id' => $futureChild->child_id,
        ]);

        $payload['session_name'] = 'Invalid Child Session';
        $payload['children'] = [$outsideChild->child_id];
        $this->post(route('role.my-vaccination-sessions.store', ['roleSlug' => 'health-worker']), $payload)
            ->assertSessionHasErrors('children');
        $this->assertDatabaseMissing('vaccination_sessions', ['session_name' => 'Invalid Child Session']);

        $this->get(route('role.my-vaccination-sessions.show', [
            'roleSlug' => 'health-worker',
            'session' => $session,
        ]))->assertOk()->assertSee('Due Child')->assertSee('View Eligible List');
    }

    public function test_health_worker_cannot_create_or_edit_sessions_outside_their_authority(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();
        $otherWorker = User::factory()->create(['email_verified_at' => now()]);
        $otherWorker->assignRole($worker->roles()->first());
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $session = $this->createSession($otherWorker, $assignedWard, $vaccine, 'Owned by another worker');

        $payload = [
            'session_name' => 'Unauthorized Session',
            'village_id' => $otherWard->id,
            'location' => 'Clinic',
            'session_date' => today()->toDateString(),
            'start_time' => '09:00',
            'vaccines' => [
                ['vaccine_id' => $vaccine->vaccine_id, 'planned_quantity' => 10],
            ],
        ];

        $this->actingAs($worker)
            ->from(route('role.my-vaccination-sessions.create', ['roleSlug' => 'health-worker']))
            ->post(route('role.my-vaccination-sessions.store', ['roleSlug' => 'health-worker']), $payload)
            ->assertRedirect(route('role.my-vaccination-sessions.create', ['roleSlug' => 'health-worker']))
            ->assertSessionHasErrors('village_id');

        $this->get(route('role.my-vaccination-sessions.edit', [
            'roleSlug' => 'health-worker',
            'session' => $session,
        ]))->assertNotFound();

        $this->assertDatabaseMissing('vaccination_sessions', ['session_name' => 'Unauthorized Session']);
    }

    /**
     * @return array{User, Ward, Ward}
     */
    private function createWorkerWithWards(): array
    {
        $role = Role::query()->firstOrCreate(['name' => 'Health Worker', 'guard_name' => 'web']);
        $worker = User::factory()->create(['email_verified_at' => now()]);
        $worker->assignRole($role);

        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Session Test Country']);
        $state = State::create([
            'country_id' => $country->id,
            'source_id' => 'vaccination-session-state',
            'name' => 'Session Test State',
        ]);
        $district = District::create([
            'state_id' => $state->id,
            'source_id' => 'vaccination-session-district',
            'name' => 'Session Test District',
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'source_id' => 'vaccination-session-township',
            'name' => 'Session Test Township',
        ]);
        $assignedWard = $township->wards()->create([
            'source_id' => 'vaccination-session-assigned-village',
            'name' => 'Assigned Session Village',
        ]);
        $otherWard = $township->wards()->create([
            'source_id' => 'vaccination-session-other-village',
            'name' => 'Other Session Village',
        ]);

        HealthWorkerAssignment::create([
            'health_worker_id' => $worker->id,
            'ward_id' => $assignedWard->id,
            'assigned_at' => today()->toDateString(),
            'is_active' => true,
        ]);

        return [$worker, $assignedWard, $otherWard];
    }

    private function createSession(User $creator, Ward $ward, Vaccine $vaccine, string $name): VaccinationSession
    {
        $session = VaccinationSession::create([
            'created_by_user_id' => $creator->id,
            'session_name' => $name,
            'session_date' => today()->addWeek(),
            'village_id' => $ward->id,
            'location' => 'Test Clinic',
            'start_time' => '09:00',
            'status_value_id' => $this->statusId('planned'),
            'created_at' => now(),
        ]);

        SessionVaccine::create([
            'session_id' => $session->session_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'planned_quantity' => 20,
        ]);

        return $session;
    }

    private function createChild(Ward $ward, string $name): Child
    {
        $parent = User::factory()->create();
        $guardian = Guardian::create([
            'user_id' => $parent->id,
            'full_name' => $name.' Guardian',
            'ward_id' => $ward->id,
        ]);

        return Child::create([
            'guardian_id' => $guardian->guardian_id,
            'full_name' => $name,
            'date_of_birth' => today()->subYears(2)->toDateString(),
        ]);
    }

    private function seedStatuses(): void
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);
    }

    private function statusId(string $key): int
    {
        $category = MasterDataCategory::query()->where('key', 'status')->firstOrFail();

        return (int) MasterDataItem::query()
            ->where('master_data_category_id', $category->id)
            ->where('key', $key)
            ->firstOrFail()
            ->getKey();
    }
}
