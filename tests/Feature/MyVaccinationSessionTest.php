<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\District;
use App\Models\Child;
use App\Models\ChildRegistration;
use App\Models\FollowUpLog;
use App\Models\Guardian;
use App\Models\HealthWorkerAssignment;
use App\Models\ImmunizationGuideline;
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
use App\Models\VaccinationSession;
use App\Models\VaccinationRecord;
use App\Services\VaccinationRecordService;
use App\Models\VaccinationSchedule;
use App\Models\Vaccine;
use App\Models\VaccineStock;
use App\Models\VaccineStockBatch;
use App\Models\VaccineStockTransaction;
use App\Models\VillageVaccineStock;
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
            ->assertDontSee('Parents Notified')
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
            ->assertSee('Session Details & Schedule')
            ->assertSee('Eligible Children')
            ->assertSee('Guideline-Based Doses')
            ->assertSee('Additional Notes')
            ->assertSee('Back to Sessions List')
            ->assertSee('name="vaccine_ids[]"', false)
            ->assertSee('OPV')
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
        ]))
            ->assertOk()
            ->assertSee('Community Immunization Day')
            ->assertSee('40 planned doses')
            ->assertDontSee('Parent Notification')
            ->assertDontSee('Parents informed');
    }

    public function test_session_creation_notifies_only_selected_eligible_parents_with_the_current_verified_ward(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'Session Notice Vaccine', 'is_active' => true]);
        $guideline = $this->createGuideline($vaccine, 1, [
            'minimum_age_days' => 0,
            'recommended_age_days' => 0,
        ]);
        $sessionDate = today()->addDays(3);

        $matchingChild = $this->createChild($assignedWard, 'Matching Address Child');
        $differentWardChild = $this->createChild($assignedWard, 'Different Current Ward Child');
        $unselectedChild = $this->createChild($assignedWard, 'Unselected Child');

        foreach ([$matchingChild, $differentWardChild, $unselectedChild] as $child) {
            VaccinationSchedule::create([
                'child_id' => $child->child_id,
                'vaccine_id' => $vaccine->vaccine_id,
                'guideline_id' => $guideline->guideline_id,
                'dose_number' => 1,
                'due_date' => $sessionDate->copy()->subDay()->toDateString(),
            ]);
        }

        $matchingParent = User::query()->findOrFail($matchingChild->guardian->user_id);
        $differentWardParent = User::query()->findOrFail($differentWardChild->guardian->user_id);
        $unselectedParent = User::query()->findOrFail($unselectedChild->guardian->user_id);
        $this->createVerifiedParentAddress($matchingParent, $matchingChild, $assignedWard);
        $this->createVerifiedParentAddress($differentWardParent, $differentWardChild, $otherWard);
        $this->createVerifiedParentAddress($unselectedParent, $unselectedChild, $assignedWard);

        $this->actingAs($worker)
            ->post(route('role.my-vaccination-sessions.store', ['roleSlug' => 'health-worker']), [
                'session_name' => 'Selected Children Vaccination Day',
                'session_type' => 'catch_up',
                'vaccine_ids' => [$vaccine->vaccine_id],
                'village_id' => $assignedWard->id,
                'location' => 'Village Health Center',
                'session_date' => $sessionDate->toDateString(),
                'start_time' => '09:00',
                'children' => [$matchingChild->child_id, $differentWardChild->child_id],
            ])
            ->assertSessionHasNoErrors();

        $session = VaccinationSession::query()
            ->where('session_name', 'Selected Children Vaccination Day')
            ->firstOrFail();

        $this->assertDatabaseCount('notifications', 1);
        $notification = Notification::query()
            ->where('session_id', $session->session_id)
            ->where('user_id', $matchingParent->id)
            ->firstOrFail();
        $this->assertSame((int) $matchingChild->guardian_id, (int) $notification->guardian_id);
        $this->assertSame('Upcoming vaccination session', $notification->title_snapshot);
        $this->assertStringContainsString('Selected Children Vaccination Day', $notification->message_snapshot);
        $this->assertNotNull($notification->sent_at);
        $this->assertDatabaseMissing('notifications', [
            'session_id' => $session->session_id,
            'user_id' => $differentWardParent->id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'session_id' => $session->session_id,
            'user_id' => $unselectedParent->id,
        ]);

        $this->actingAs($matchingParent)
            ->get(route('parent.notifications.index'))
            ->assertOk()
            ->assertSee('Upcoming vaccination session')
            ->assertSee('Selected Children Vaccination Day')
            ->assertSee('View session');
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

    public function test_legacy_session_without_type_uses_catch_up_when_viewed(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'Legacy Session Vaccine', 'is_active' => true]);
        $session = $this->createSession($worker, $assignedWard, $vaccine, 'Legacy Session');
        $session->session_type = null;

        $viewedSession = app(\App\Services\MyVaccinationSessionService::class)
            ->getSessionForView($session, $worker);

        $this->assertNotNull($viewedSession);
        $this->assertSame('catch_up', $viewedSession->session_type);
    }

    public function test_attendance_records_administered_doses_and_queues_absent_children_for_follow_up(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $session = $this->createSession($worker, $assignedWard, $vaccine, 'Attendance Session');
        $session->session_date = today();
        $session->save();
        $guideline = $this->createGuideline($vaccine, 1, [
            'recommended_age_days' => 0,
            'minimum_age_days' => 0,
        ]);

        $presentChild = $this->createChild($assignedWard, 'Present Child');
        $noVaccineChild = $this->createChild($assignedWard, 'Second Child');
        $absentChild = $this->createChild($assignedWard, 'Absent Child');
        $presentSchedule = VaccinationSchedule::create([
            'child_id' => $presentChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_id' => $guideline->guideline_id,
            'dose_number' => 1,
            'due_date' => today()->toDateString(),
        ]);
        $noVaccineSchedule = VaccinationSchedule::create([
            'child_id' => $noVaccineChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_id' => $guideline->guideline_id,
            'dose_number' => 1,
            'due_date' => today()->toDateString(),
        ]);
        VaccinationSchedule::create([
            'child_id' => $absentChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_id' => $guideline->guideline_id,
            'dose_number' => 1,
            'due_date' => today()->toDateString(),
        ]);
        $batch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => 'SESSION-BCG-001',
            'received_date' => today()->toDateString(),
            'expiry_date' => today()->addYear()->toDateString(),
        ]);
        $villageStock = VillageVaccineStock::create([
            'village_id' => $assignedWard->id,
            'batch_id' => $batch->batch_id,
            'quantity_on_hand' => 2,
        ]);
        VaccineStockTransaction::create([
            'batch_id' => $batch->batch_id,
            'village_id' => $assignedWard->id,
            'transaction_type_value_id' => $this->stockTransactionTypeId('receipt'),
            'quantity_change' => 2,
            'reference_type' => 'vaccine_request_receipt',
            'reference_id' => 99,
            'performed_by_user_id' => $worker->id,
            'transaction_date' => now(),
        ]);

        $presentRoster = SessionChild::create([
            'session_id' => $session->session_id,
            'child_id' => $presentChild->child_id,
        ]);
        $absentRoster = SessionChild::create([
            'session_id' => $session->session_id,
            'child_id' => $absentChild->child_id,
        ]);
        $noVaccineRoster = SessionChild::create([
            'session_id' => $session->session_id,
            'child_id' => $noVaccineChild->child_id,
        ]);

        $presentPayload = [
            'attendance' => [
                $presentRoster->session_child_id => [
                    'status' => 'present',
                    'schedule_ids' => [$presentSchedule->schedule_id],
                ],
            ],
        ];
        $secondVisitPayload = [
            'attendance' => [
                $noVaccineRoster->session_child_id => [
                    'status' => 'present',
                    'schedule_ids' => [$noVaccineSchedule->schedule_id],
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
            ->assertSee('name="attendance['.$presentRoster->session_child_id.'][schedule_ids][]"', false);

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
        $this->assertDatabaseHas('session_children', [
            'session_child_id' => $noVaccineRoster->session_child_id,
            'attendance_status_value_id' => null,
        ]);
        $this->assertDatabaseMissing('follow_up_logs', [
            'session_id' => $session->session_id,
            'child_id' => $noVaccineChild->child_id,
        ]);
        $this->assertDatabaseHas('vaccination_records', [
            'session_id' => $session->session_id,
            'child_id' => $presentChild->child_id,
            'schedule_id' => $presentSchedule->schedule_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'batch_id' => $batch->batch_id,
        ]);
        $this->assertDatabaseHas('village_vaccine_stock', [
            'village_stock_id' => $villageStock->village_stock_id,
            'quantity_on_hand' => 1,
        ]);
        $this->assertDatabaseHas('vaccine_stock_transactions', [
            'village_id' => $assignedWard->id,
            'reference_type' => 'vaccination_record',
            'reference_id' => VaccinationRecord::query()->value('record_id'),
            'quantity_change' => -1,
        ]);
        $this->assertNotNull($presentSchedule->fresh()->completed_at);
        $this->assertNull($noVaccineSchedule->fresh()->completed_at);
        $this->assertNull($noVaccineRoster->fresh()->attendanceStatus);

        $this->assertDatabaseHas('vaccination_sessions', [
            'session_id' => $session->session_id,
            'status_value_id' => $this->statusId('planned'),
        ]);

        $this->actingAs($worker)
            ->post(route('role.my-vaccination-sessions.attendance', [
                'roleSlug' => 'health-worker',
                'session' => $session,
            ]), [])
            ->assertSessionHasErrors('attendance');

        $this->get(route('role.my-vaccination-sessions.show', [
            'roleSlug' => 'health-worker',
            'session' => $session,
        ]))
            ->assertOk()
            ->assertSee('Second Child')
            ->assertSee('Pending / Not recorded')
            ->assertSee('Administered and saved');

        $this->actingAs($worker)
            ->post(route('role.my-vaccination-sessions.attendance', [
                'roleSlug' => 'health-worker',
                'session' => $session,
            ]), $secondVisitPayload)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('session_children', [
            'session_child_id' => $noVaccineRoster->session_child_id,
            'attendance_status_value_id' => $this->statusId('present'),
        ]);
        $this->assertDatabaseHas('vaccination_records', [
            'session_id' => $session->session_id,
            'child_id' => $noVaccineChild->child_id,
            'schedule_id' => $noVaccineSchedule->schedule_id,
        ]);
        $this->assertDatabaseHas('village_vaccine_stock', [
            'village_stock_id' => $villageStock->village_stock_id,
            'quantity_on_hand' => 0,
        ]);
        $this->assertSame(
            1,
            VaccinationRecord::query()
                ->where('session_id', $session->session_id)
                ->where('child_id', $presentChild->child_id)
                ->count()
        );
        $this->assertDatabaseCount('vaccination_records', 2);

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

        $this->assertDatabaseCount('vaccination_records', 2);
        $this->assertDatabaseCount('follow_up_logs', 1);
    }

    public function test_insufficient_village_stock_rolls_back_all_attendance_records_without_negative_balance(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'Limited Village Vaccine', 'is_active' => true]);
        $session = $this->createSession($worker, $assignedWard, $vaccine, 'Limited Stock Session');
        $session->session_date = today();
        $session->save();
        $guideline = $this->createGuideline($vaccine, 1, [
            'recommended_age_days' => 0,
            'minimum_age_days' => 0,
        ]);
        $batch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => 'LIMITED-VILLAGE-001',
            'received_date' => today()->toDateString(),
            'expiry_date' => today()->addYear()->toDateString(),
        ]);
        $villageStock = VillageVaccineStock::create([
            'village_id' => $assignedWard->id,
            'batch_id' => $batch->batch_id,
            'quantity_on_hand' => 1,
        ]);
        $attendance = [];
        $scheduleIds = [];

        foreach (['First Eligible Child', 'Second Eligible Child'] as $name) {
            $child = $this->createChild($assignedWard, $name);
            $schedule = VaccinationSchedule::create([
                'child_id' => $child->child_id,
                'vaccine_id' => $vaccine->vaccine_id,
                'guideline_id' => $guideline->guideline_id,
                'dose_number' => 1,
                'due_date' => today()->toDateString(),
            ]);
            $sessionChild = SessionChild::create([
                'session_id' => $session->session_id,
                'child_id' => $child->child_id,
            ]);
            $attendance[$sessionChild->session_child_id] = [
                'status' => 'present',
                'schedule_ids' => [$schedule->schedule_id],
            ];
            $scheduleIds[] = $schedule->schedule_id;
        }

        $this->actingAs($worker)
            ->from(route('role.my-vaccination-sessions.show', [
                'roleSlug' => 'health-worker',
                'session' => $session,
            ]))
            ->post(route('role.my-vaccination-sessions.attendance', [
                'roleSlug' => 'health-worker',
                'session' => $session,
            ]), ['attendance' => $attendance])
            ->assertRedirect()
            ->assertSessionHasErrors();

        $this->assertDatabaseCount('vaccination_records', 0);
        $this->assertDatabaseHas('village_vaccine_stock', [
            'village_stock_id' => $villageStock->village_stock_id,
            'quantity_on_hand' => 1,
        ]);
        $this->assertDatabaseMissing('vaccine_stock_transactions', [
            'reference_type' => 'vaccination_record',
        ]);
        foreach ($scheduleIds as $scheduleId) {
            $this->assertNull(VaccinationSchedule::query()->findOrFail($scheduleId)->completed_at);
        }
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
        $guideline = $this->createGuideline($vaccine, 1, [
            'recommended_age_days' => 0,
            'minimum_age_days' => 0,
        ]);

        foreach ([
            [$dueChild, today()->addDays(3), null],
            [$futureChild, today()->addDays(8), null],
            [$completedChild, today()->addDays(2), now()],
            [$outsideChild, today()->addDays(2), null],
        ] as [$child, $dueDate, $completedAt]) {
            VaccinationSchedule::create([
                'child_id' => $child->child_id,
                'vaccine_id' => $vaccine->vaccine_id,
                'guideline_id' => $guideline->guideline_id,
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
            ->assertJsonPath('children.0.vaccines.0', 'Penta')
            ->assertJsonPath('children.0.doses.0.dose_number', 1);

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

    public function test_routine_milestone_lists_guideline_doses_and_excludes_completed_doses(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'Routine Penta', 'is_active' => true]);
        $unselectedVaccine = Vaccine::create(['vaccine_name' => 'Routine OPV', 'is_active' => true]);
        $guideline = $this->createGuideline($vaccine, 1, [
            'recommended_age_months' => 2,
            'minimum_age_days' => 0,
        ]);
        $unselectedGuideline = $this->createGuideline($unselectedVaccine, 1, [
            'recommended_age_months' => 2,
            'minimum_age_days' => 0,
        ]);
        $sessionDate = today()->addDays(7);
        $eligibleChild = $this->createChild($assignedWard, 'Routine Due Child');
        $eligibleChild->update(['date_of_birth' => $sessionDate->copy()->subMonths(3)]);
        $completedChild = $this->createChild($assignedWard, 'Routine Completed Child');
        $completedChild->update(['date_of_birth' => $sessionDate->copy()->subMonths(3)]);
        $unselectedChild = $this->createChild($assignedWard, 'Unselected Vaccine Child');
        $unselectedChild->update(['date_of_birth' => $sessionDate->copy()->subMonths(3)]);

        $eligibleSchedule = VaccinationSchedule::create([
            'child_id' => $eligibleChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_id' => $guideline->guideline_id,
            'dose_number' => 1,
            'due_date' => $sessionDate->copy()->subDay()->toDateString(),
        ]);
        $completedSchedule = VaccinationSchedule::create([
            'child_id' => $completedChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_id' => $guideline->guideline_id,
            'dose_number' => 1,
            'due_date' => $sessionDate->copy()->subDay()->toDateString(),
        ]);
        $this->createRecord($worker, $completedChild, $vaccine, 1, today()->subMonth(), $completedSchedule);
        VaccinationSchedule::create([
            'child_id' => $unselectedChild->child_id,
            'vaccine_id' => $unselectedVaccine->vaccine_id,
            'guideline_id' => $unselectedGuideline->guideline_id,
            'dose_number' => 1,
            'due_date' => $sessionDate->copy()->subDay()->toDateString(),
        ]);

        $this->actingAs($worker)
            ->getJson(route('role.my-vaccination-sessions.eligible-children', [
                'roleSlug' => 'health-worker',
                'session_date' => $sessionDate->toDateString(),
                'session_type' => 'routine',
                'milestone_age_months' => 2,
            ]))
            ->assertOk()
            ->assertJsonCount(0, 'children')
            ->assertJsonCount(2, 'routine_vaccines')
            ->assertJsonFragment(['vaccine_name' => 'Routine Penta'])
            ->assertJsonFragment(['vaccine_name' => 'Routine OPV']);

        $this->actingAs($worker)
            ->getJson(route('role.my-vaccination-sessions.eligible-children', [
                'roleSlug' => 'health-worker',
                'village_id' => $assignedWard->id,
                'session_date' => $sessionDate->toDateString(),
                'session_type' => 'routine',
                'milestone_age_months' => 2,
                'vaccine_ids' => [$vaccine->vaccine_id],
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'children')
            ->assertJsonPath('children.0.name', 'Routine Due Child')
            ->assertJsonPath('children.0.doses.0.dose_number', 1)
            ->assertJsonCount(1, 'routine_doses')
            ->assertJsonPath('routine_doses.0.vaccine_name', 'Routine Penta');

        $this->post(route('role.my-vaccination-sessions.store', ['roleSlug' => 'health-worker']), [
            'session_name' => 'Routine Two Month Session',
            'session_type' => 'routine',
            'milestone_age_months' => 2,
            'vaccine_ids' => [$vaccine->vaccine_id],
            'village_id' => $assignedWard->id,
            'location' => 'Village Clinic',
            'session_date' => $sessionDate->toDateString(),
            'start_time' => '09:00',
            'children' => [$eligibleChild->child_id],
        ])->assertSessionHasNoErrors();

        $session = VaccinationSession::query()
            ->where('session_name', 'Routine Two Month Session')
            ->firstOrFail();
        $this->assertSame('routine', $session->session_type);
        $this->assertSame(2, (int) $session->milestone_age_months);
        $this->assertDatabaseHas('session_vaccines', [
            'session_id' => $session->session_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'planned_quantity' => 1,
        ]);
        $this->assertDatabaseHas('session_children', [
            'session_id' => $session->session_id,
            'child_id' => $eligibleChild->child_id,
        ]);
        $this->assertDatabaseMissing('session_children', [
            'session_id' => $session->session_id,
            'child_id' => $completedChild->child_id,
        ]);
        $this->assertDatabaseMissing('session_children', [
            'session_id' => $session->session_id,
            'child_id' => $unselectedChild->child_id,
        ]);
    }

    public function test_catch_up_vaccine_selection_filters_children_and_is_revalidated_when_saving(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $vaccineA = Vaccine::create(['vaccine_name' => 'Selected Vaccine A', 'is_active' => true]);
        $vaccineB = Vaccine::create(['vaccine_name' => 'Unselected Vaccine B', 'is_active' => true]);
        $guidelineA = $this->createGuideline($vaccineA, 1);
        $guidelineB = $this->createGuideline($vaccineB, 1);
        $childA = $this->createChild($assignedWard, 'Child Due For A');
        $childB = $this->createChild($assignedWard, 'Child Due For B');
        $completedChild = $this->createChild($assignedWard, 'Child Completed A');
        $scheduleA = VaccinationSchedule::create([
            'child_id' => $childA->child_id,
            'vaccine_id' => $vaccineA->vaccine_id,
            'guideline_id' => $guidelineA->guideline_id,
            'dose_number' => 1,
            'due_date' => today()->toDateString(),
        ]);
        VaccinationSchedule::create([
            'child_id' => $childB->child_id,
            'vaccine_id' => $vaccineB->vaccine_id,
            'guideline_id' => $guidelineB->guideline_id,
            'dose_number' => 1,
            'due_date' => today()->toDateString(),
        ]);
        $completedSchedule = VaccinationSchedule::create([
            'child_id' => $completedChild->child_id,
            'vaccine_id' => $vaccineA->vaccine_id,
            'guideline_id' => $guidelineA->guideline_id,
            'dose_number' => 1,
            'due_date' => today()->toDateString(),
        ]);
        $this->createRecord($worker, $completedChild, $vaccineA, 1, today(), $completedSchedule);

        $this->actingAs($worker)
            ->getJson(route('role.my-vaccination-sessions.eligible-children', [
                'roleSlug' => 'health-worker',
                'village_id' => $assignedWard->id,
                'session_date' => today()->toDateString(),
                'session_type' => 'catch_up',
                'vaccine_ids' => [$vaccineA->vaccine_id],
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'children')
            ->assertJsonPath('children.0.name', 'Child Due For A')
            ->assertJsonPath('children.0.doses.0.vaccine_id', $vaccineA->vaccine_id);

        $this->actingAs($worker)
            ->getJson(route('role.my-vaccination-sessions.eligible-children', [
                'roleSlug' => 'health-worker',
                'village_id' => $assignedWard->id,
                'session_date' => today()->toDateString(),
                'session_type' => 'catch_up',
                'vaccine_ids' => [$vaccineA->vaccine_id, $vaccineB->vaccine_id],
            ]))
            ->assertOk()
            ->assertJsonCount(2, 'children');

        $invalidPayload = [
            'session_name' => 'Invalid Selected Vaccine Session',
            'session_type' => 'catch_up',
            'vaccine_ids' => [$vaccineA->vaccine_id],
            'village_id' => $assignedWard->id,
            'location' => 'Village Clinic',
            'session_date' => today()->toDateString(),
            'start_time' => '09:00',
            'children' => [$childB->child_id],
        ];
        $this->post(route('role.my-vaccination-sessions.store', ['roleSlug' => 'health-worker']), $invalidPayload)
            ->assertSessionHasErrors('children');

        $validPayload = $invalidPayload;
        $validPayload['session_name'] = 'Selected Vaccine Session';
        $validPayload['children'] = [$childA->child_id];
        $this->post(route('role.my-vaccination-sessions.store', ['roleSlug' => 'health-worker']), $validPayload)
            ->assertSessionHasNoErrors();

        $session = VaccinationSession::query()
            ->where('session_name', 'Selected Vaccine Session')
            ->firstOrFail();
        $this->assertDatabaseHas('session_vaccines', [
            'session_id' => $session->session_id,
            'vaccine_id' => $vaccineA->vaccine_id,
            'planned_quantity' => 1,
        ]);
        $this->assertDatabaseMissing('session_vaccines', [
            'session_id' => $session->session_id,
            'vaccine_id' => $vaccineB->vaccine_id,
        ]);
    }

    public function test_six_calendar_month_deadline_updates_status_and_filters_session_eligibility(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-09-30 09:00:00'));
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $birthVaccine = Vaccine::create(['vaccine_name' => 'Birth Dose Example', 'is_active' => true]);
        $pentaVaccine = Vaccine::create(['vaccine_name' => 'Pentavalent Example', 'is_active' => true]);
        $futureVaccine = Vaccine::create(['vaccine_name' => 'Future Dose Example', 'is_active' => true]);
        $birthGuideline = $this->createGuideline($birthVaccine, 1, [
            'recommended_age_days' => null,
            'recommended_age_months' => 0,
            'minimum_age_days' => 0,
        ]);
        $pentaDoseOneGuideline = $this->createGuideline($pentaVaccine, 1, [
            'recommended_age_days' => null,
            'recommended_age_months' => 2,
            'minimum_age_days' => 0,
        ]);
        $pentaDoseTwoGuideline = $this->createGuideline($pentaVaccine, 2, [
            'recommended_age_days' => null,
            'recommended_age_months' => 4,
            'minimum_age_days' => 0,
            'minimum_interval_days' => 30,
        ]);
        $birthDate = \Illuminate\Support\Carbon::parse('2026-05-31');
        $child = $this->createChild($assignedWard, 'Calendar Deadline Child');
        $child->update(['date_of_birth' => $birthDate->toDateString()]);
        $completedChild = $this->createChild($assignedWard, 'Completed Birth Dose Child');
        $completedChild->update(['date_of_birth' => $birthDate->toDateString()]);

        $birthSchedule = VaccinationSchedule::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $birthVaccine->vaccine_id,
            'guideline_id' => $birthGuideline->guideline_id,
            'dose_number' => 1,
            'due_date' => $birthDate->toDateString(),
        ]);
        $pentaDoseOneDate = $birthDate->copy()->addMonthsNoOverflow(2);
        $pentaDoseOneSchedule = VaccinationSchedule::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $pentaVaccine->vaccine_id,
            'guideline_id' => $pentaDoseOneGuideline->guideline_id,
            'dose_number' => 1,
            'due_date' => $pentaDoseOneDate->toDateString(),
        ]);
        $pentaDoseTwoDate = $birthDate->copy()->addMonthsNoOverflow(4);
        $pentaDoseTwoSchedule = VaccinationSchedule::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $pentaVaccine->vaccine_id,
            'guideline_id' => $pentaDoseTwoGuideline->guideline_id,
            'dose_number' => 2,
            'due_date' => $pentaDoseTwoDate->toDateString(),
        ]);
        $completedSchedule = VaccinationSchedule::create([
            'child_id' => $completedChild->child_id,
            'vaccine_id' => $birthVaccine->vaccine_id,
            'guideline_id' => $birthGuideline->guideline_id,
            'dose_number' => 1,
            'due_date' => $birthDate->toDateString(),
        ]);
        $this->createRecord(
            $worker,
            $completedChild,
            $birthVaccine,
            1,
            $birthDate,
            $completedSchedule
        );
        $futureSchedule = VaccinationSchedule::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $futureVaccine->vaccine_id,
            'dose_number' => 1,
            'due_date' => today()->addDay()->toDateString(),
        ]);

        $this->artisan('vaccination-schedules:refresh-statuses')->assertExitCode(0);
        $this->assertSame('overdue', $birthSchedule->fresh()->status->key);
        $this->assertSame('overdue', $pentaDoseOneSchedule->fresh()->status->key);
        $this->assertSame('overdue', $pentaDoseTwoSchedule->fresh()->status->key);
        $this->assertSame('upcoming', $futureSchedule->fresh()->status->key);
        $this->assertSame('completed', $completedSchedule->fresh()->status->key);
        $this->assertNotNull($completedSchedule->fresh()->completed_at);
        $this->assertSame(0, app(\App\Services\MyImmunizationMonitoringService::class)->refreshScheduleStatuses());
        $this->assertSame('2026-05-31', $birthSchedule->fresh()->due_date->toDateString());

        $this->actingAs($worker)
            ->getJson(route('role.my-vaccination-sessions.eligible-children', [
                'roleSlug' => 'health-worker',
                'village_id' => $assignedWard->id,
                'session_date' => today()->toDateString(),
                'session_type' => 'catch_up',
                'vaccine_ids' => [$birthVaccine->vaccine_id],
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'children')
            ->assertJsonPath('children.0.name', 'Calendar Deadline Child');

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-29 09:00:00'));
        $this->artisan('vaccination-schedules:refresh-statuses')->assertExitCode(0);
        $this->assertSame('overdue', $birthSchedule->fresh()->status->key);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-30 09:00:00'));
        $this->artisan('vaccination-schedules:refresh-statuses')->assertExitCode(0);
        $this->assertSame('skipped', $birthSchedule->fresh()->status->key);

        $this->actingAs($worker)
            ->getJson(route('role.my-vaccination-sessions.eligible-children', [
                'roleSlug' => 'health-worker',
                'village_id' => $assignedWard->id,
                'session_date' => today()->toDateString(),
                'session_type' => 'catch_up',
                'vaccine_ids' => [$birthVaccine->vaccine_id],
            ]))
            ->assertOk()
            ->assertJsonCount(0, 'children');

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-31 09:00:00'));
        $this->artisan('vaccination-schedules:refresh-statuses')->assertExitCode(0);
        $this->actingAs($worker)
            ->getJson(route('role.my-vaccination-sessions.eligible-children', [
                'roleSlug' => 'health-worker',
                'village_id' => $assignedWard->id,
                'session_date' => today()->toDateString(),
                'session_type' => 'catch_up',
                'vaccine_ids' => [$pentaVaccine->vaccine_id],
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'children')
            ->assertJsonPath('children.0.name', 'Calendar Deadline Child')
            ->assertJsonCount(1, 'children.0.doses')
            ->assertJsonPath('children.0.doses.0.dose_number', 1);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-31 09:00:00'));
        $this->artisan('vaccination-schedules:refresh-statuses')->assertExitCode(0);
        $this->assertSame('skipped', $pentaDoseOneSchedule->fresh()->status->key);
        $this->assertSame('overdue', $pentaDoseTwoSchedule->fresh()->status->key);
        $this->assertSame('completed', $completedSchedule->fresh()->status->key);
        $this->assertSame(5, VaccinationSchedule::query()->count());
        $this->assertSame('2026-07-31', $pentaDoseOneSchedule->fresh()->due_date->toDateString());

        $this->actingAs($worker)
            ->getJson(route('role.my-vaccination-sessions.eligible-children', [
                'roleSlug' => 'health-worker',
                'village_id' => $assignedWard->id,
                'session_date' => today()->toDateString(),
                'session_type' => 'catch_up',
                'vaccine_ids' => [$pentaVaccine->vaccine_id],
            ]))
            ->assertOk()
            ->assertJsonCount(0, 'children');

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-09-30 09:00:00'));
        $this->artisan('vaccination-schedules:refresh-statuses')->assertExitCode(0);
        $this->assertSame('overdue', $birthSchedule->fresh()->status->key);
        $this->assertSame('completed', $completedSchedule->fresh()->status->key);
    }

    public function test_catch_up_session_supports_mixed_ages_and_enforces_age_and_interval_rules(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'Catch-up Penta', 'is_active' => true]);
        $guideline = $this->createGuideline($vaccine, 2, [
            'recommended_age_months' => 4,
            'minimum_age_days' => 0,
            'maximum_age_months' => 24,
            'minimum_interval_days' => 30,
        ]);

        $eligibleChild = $this->createChild($assignedWard, 'Interval Eligible Child');
        $eligibleChild->update(['date_of_birth' => today()->subMonths(8)]);
        $tooSoonChild = $this->createChild($assignedWard, 'Interval Too Soon Child');
        $tooSoonChild->update(['date_of_birth' => today()->subMonths(8)]);
        $overAgeChild = $this->createChild($assignedWard, 'Over Age Child');
        $overAgeChild->update(['date_of_birth' => today()->subYears(3)]);
        $underAgeChild = $this->createChild($assignedWard, 'Minimum Age Child');
        $underAgeChild->update(['date_of_birth' => today()->subDays(10)]);
        $mixedAgeChild = $this->createChild($assignedWard, 'Mixed Age Child');
        $mixedAgeChild->update(['date_of_birth' => today()->subYears(3)]);
        $mismatchedDoseChild = $this->createChild($assignedWard, 'Mismatched Dose Child');
        $mismatchedDoseChild->update(['date_of_birth' => today()->subMonths(8)]);
        $expiredChild = $this->createChild($assignedWard, 'Expired Guideline Child');
        $futureGuidelineChild = $this->createChild($assignedWard, 'Future Guideline Child');

        foreach ([
            [$eligibleChild, today()->subDays(50)],
            [$tooSoonChild, today()->subDays(10)],
            [$overAgeChild, today()->subDays(60)],
        ] as [$child, $previousDoseDate]) {
            $this->createRecord($worker, $child, $vaccine, 1, $previousDoseDate);
            VaccinationSchedule::create([
                'child_id' => $child->child_id,
                'vaccine_id' => $vaccine->vaccine_id,
                'guideline_id' => $guideline->guideline_id,
                'dose_number' => 2,
                'due_date' => today()->subDay()->toDateString(),
            ]);
        }

        $minimumAgeGuideline = $this->createGuideline($vaccine, 1, [
            'recommended_age_days' => 0,
            'minimum_age_days' => 30,
        ]);
        VaccinationSchedule::create([
            'child_id' => $underAgeChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_id' => $minimumAgeGuideline->guideline_id,
            'dose_number' => 1,
            'due_date' => today()->subDay()->toDateString(),
        ]);
        VaccinationSchedule::create([
            'child_id' => $mixedAgeChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_id' => $minimumAgeGuideline->guideline_id,
            'dose_number' => 1,
            'due_date' => today()->subDay()->toDateString(),
        ]);
        VaccinationSchedule::create([
            'child_id' => $mismatchedDoseChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_id' => $guideline->guideline_id,
            'dose_number' => 1,
            'due_date' => today()->subDay()->toDateString(),
        ]);
        $expiredVaccine = Vaccine::create(['vaccine_name' => 'Expired Guideline Vaccine', 'is_active' => true]);
        $expiredGuideline = $this->createGuideline($expiredVaccine, 1, [
            'effective_until' => today()->subDay()->toDateString(),
        ]);
        VaccinationSchedule::create([
            'child_id' => $expiredChild->child_id,
            'vaccine_id' => $expiredVaccine->vaccine_id,
            'guideline_id' => $expiredGuideline->guideline_id,
            'dose_number' => 1,
            'due_date' => today()->subDay()->toDateString(),
        ]);
        $futureVaccine = Vaccine::create(['vaccine_name' => 'Future Guideline Vaccine', 'is_active' => true]);
        $futureGuideline = $this->createGuideline($futureVaccine, 1, [
            'effective_from' => today()->addDay()->toDateString(),
        ]);
        VaccinationSchedule::create([
            'child_id' => $futureGuidelineChild->child_id,
            'vaccine_id' => $futureVaccine->vaccine_id,
            'guideline_id' => $futureGuideline->guideline_id,
            'dose_number' => 1,
            'due_date' => today()->subDay()->toDateString(),
        ]);

        $this->actingAs($worker)
            ->getJson(route('role.my-vaccination-sessions.eligible-children', [
                'roleSlug' => 'health-worker',
                'village_id' => $assignedWard->id,
                'session_date' => today()->toDateString(),
                'session_type' => 'catch_up',
                'vaccine_ids' => [
                    $vaccine->vaccine_id,
                    $expiredVaccine->vaccine_id,
                    $futureVaccine->vaccine_id,
                ],
            ]))
            ->assertOk()
            ->assertJsonCount(2, 'children')
            ->assertJsonPath('children.0.name', 'Interval Eligible Child')
            ->assertJsonPath('children.0.doses.0.dose_number', 2)
            ->assertJsonPath('children.0.age', '8 months')
            ->assertJsonFragment([
                'name' => 'Mixed Age Child',
                'age' => '3 years',
            ]);

        $this->post(route('role.my-vaccination-sessions.store', ['roleSlug' => 'health-worker']), [
            'session_name' => 'Mixed Age Catch-up Session',
            'session_type' => 'catch_up',
            'vaccine_ids' => [$vaccine->vaccine_id],
            'village_id' => $assignedWard->id,
            'location' => 'Village Clinic',
            'session_date' => today()->toDateString(),
            'start_time' => '09:00',
            'children' => [$eligibleChild->child_id, $mixedAgeChild->child_id],
        ])->assertSessionHasNoErrors();

        $session = VaccinationSession::query()
            ->where('session_name', 'Mixed Age Catch-up Session')
            ->firstOrFail();
        $this->assertSame('catch_up', $session->session_type);
        $this->assertDatabaseCount('session_children', 2);
        $this->assertDatabaseHas('session_vaccines', [
            'session_id' => $session->session_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'planned_quantity' => 2,
        ]);

        $this->post(route('role.my-vaccination-sessions.store', ['roleSlug' => 'health-worker']), [
            'session_name' => 'Invalid Catch-up Session',
            'session_type' => 'catch_up',
            'vaccine_ids' => [$vaccine->vaccine_id],
            'village_id' => $assignedWard->id,
            'location' => 'Village Clinic',
            'session_date' => today()->toDateString(),
            'start_time' => '09:00',
            'children' => [$tooSoonChild->child_id],
        ])->assertSessionHasErrors('children');

        $this->assertDatabaseMissing('vaccination_sessions', [
            'session_name' => 'Invalid Catch-up Session',
        ]);
    }

    public function test_duplicate_vaccination_doses_are_rejected(): void
    {
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'Duplicate Check Vaccine', 'is_active' => true]);
        $child = $this->createChild($assignedWard, 'Duplicate Dose Child');
        $this->createRecord($worker, $child, $vaccine, 1, today()->subWeek());

        try {
            app(VaccinationRecordService::class)->storeVaccinationRecord(
                [
                    'child_id' => $child->child_id,
                    'vaccine_id' => $vaccine->vaccine_id,
                    'dose_number' => 1,
                    'administered_at' => today(),
                ],
                (int) $worker->getKey(),
                collect([$assignedWard->id])
            );
            $this->fail('A duplicate vaccination dose must be rejected.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('dose_number', $exception->errors());
        }

        try {
            $this->createRecord(
                $worker,
                $child,
                $vaccine,
                1,
                today()
            );
            $this->fail('The database must reject duplicate child, vaccine, and dose records.');
        } catch (\Illuminate\Database\QueryException) {
            $this->assertDatabaseCount('vaccination_records', 1);
        }

        $this->assertDatabaseCount('vaccination_records', 1);
    }

    public function test_existing_session_children_remain_visible_when_their_due_schedule_has_changed(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'Legacy Session Vaccine', 'is_active' => true]);
        $session = $this->createSession($worker, $assignedWard, $vaccine, 'Existing Session Roster');
        $child = $this->createChild($assignedWard, 'Previously Linked Child');
        $session->children()->create(['child_id' => $child->child_id]);

        $this->actingAs($worker)
            ->getJson(route('role.my-vaccination-sessions.eligible-children', [
                'roleSlug' => 'health-worker',
                'village_id' => $assignedWard->id,
                'session_date' => $session->session_date->toDateString(),
                'session_type' => 'catch_up',
                'vaccine_ids' => $session->vaccines->pluck('vaccine_id')->all(),
                'session_id' => $session->session_id,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'children')
            ->assertJsonPath('children.0.id', (string) $child->child_id)
            ->assertJsonPath('children.0.eligible', false)
            ->assertJsonPath('children.0.already_linked', true);

        $this->put(route('role.my-vaccination-sessions.update', [
            'roleSlug' => 'health-worker',
            'session' => $session,
        ]), [
            'session_type' => 'catch_up',
            'vaccine_ids' => $session->vaccines->pluck('vaccine_id')->all(),
            'session_name' => $session->session_name,
            'village_id' => $assignedWard->id,
            'location' => $session->location,
            'session_date' => $session->session_date->toDateString(),
            'start_time' => '09:00',
            'status' => 'planned',
            'children' => [$child->child_id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('session_children', [
            'session_id' => $session->session_id,
            'child_id' => $child->child_id,
        ]);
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

    private function createVerifiedParentAddress(User $parent, Child $child, Ward $ward): void
    {
        ChildRegistration::create([
            'parent_user_id' => $parent->id,
            'ward_id' => $ward->id,
            'child_name' => $child->full_name,
            'date_of_birth' => $child->date_of_birth?->toDateString(),
            'status' => ChildRegistration::STATUS_VERIFIED,
            'child_id' => $child->child_id,
            'reviewed_at' => now(),
        ]);
        UserAddress::create([
            'user_id' => $parent->id,
            'ward_id' => $ward->id,
            'assigned_at' => today()->toDateString(),
            'is_primary' => true,
            'is_active' => true,
        ]);
    }

    private function createGuideline(
        Vaccine $vaccine,
        int $doseNumber,
        array $attributes = []
    ): ImmunizationGuideline {
        return ImmunizationGuideline::create($attributes + [
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_name' => $vaccine->vaccine_name.' Dose '.$doseNumber,
            'version' => 'session-test',
            'dose_number' => $doseNumber,
            'recommended_age_days' => 0,
            'minimum_age_days' => 0,
            'effective_from' => null,
            'effective_until' => null,
            'is_active' => true,
        ]);
    }

    private function createRecord(
        User $worker,
        Child $child,
        Vaccine $vaccine,
        int $doseNumber,
        \Illuminate\Support\Carbon $administeredAt,
        ?VaccinationSchedule $schedule = null
    ): VaccinationRecord {
        return VaccinationRecord::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'schedule_id' => $schedule?->schedule_id,
            'dose_number' => $doseNumber,
            'administered_at' => $administeredAt,
            'administered_by_user_id' => $worker->id,
            'record_source' => VaccinationRecord::SOURCE_ADMINISTERED,
            'created_at' => now(),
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

    private function stockTransactionTypeId(string $key): int
    {
        $category = MasterDataCategory::query()
            ->where('key', 'stock-transaction-type')
            ->firstOrFail();

        return (int) MasterDataItem::query()
            ->where('master_data_category_id', $category->id)
            ->where('key', $key)
            ->firstOrFail()
            ->getKey();
    }
}
