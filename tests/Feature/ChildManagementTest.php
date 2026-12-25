<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\ChildRegistration;
use App\Models\ImmunizationGuideline;
use App\Models\Country;
use App\Models\District;
use App\Models\Guardian;
use App\Models\HealthWorkerAssignment;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\VaccinationSchedule;
use App\Models\VaccinationRecord;
use App\Models\Vaccine;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChildManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_can_submit_a_child_registration_and_only_sees_their_own_submissions(): void
    {
        [, $parent, $assignedWard] = $this->createUsersAndWards();
        $vaccine = Vaccine::create([
            'vaccine_name' => 'Parent Reported BCG',
            'is_active' => true,
        ]);

        ChildRegistration::create([
            'parent_user_id' => User::factory()->create()->id,
            'ward_id' => $assignedWard->id,
            'child_name' => 'Another Parent Child',
            'date_of_birth' => today()->subYears(2)->toDateString(),
            'status' => ChildRegistration::STATUS_PENDING,
        ]);

        $this->actingAs($parent)
            ->get(route('child-registrations.create'))
            ->assertOk()
            ->assertSee('Register New Child')
            ->assertSee('Submit for Verification')
            ->assertSee('Child’s full name')
            ->assertSee('Gender')
            ->assertSee('Place of birth')
            ->assertSee('Birth weight (lb)')
            ->assertSee('Birth registration number (optional)')
            ->assertSee('Immunization Schedule')
            ->assertSee('Health Education')
            ->assertSee('Parent Reported BCG')
            ->assertSee('Add previous dose')
            ->assertSee('Dose number')
            ->assertDontSee('name="township_id"', false)
            ->assertDontSee('name="ward_id"', false);

        $otherTownship = Township::create([
            'district_id' => $assignedWard->township->district_id,
            'source_id' => 'child-management-other-township',
            'name' => 'Other Child Management Township',
        ]);
        $otherTownshipWard = $otherTownship->wards()->create([
            'source_id' => 'child-management-other-township-village',
            'name' => 'Other Township Village',
        ]);

        $this->actingAs($parent)
            ->post(route('child-registrations.store'), [
                'child_name' => 'Wrong Village Child',
                'date_of_birth' => today()->subYears(2)->toDateString(),
                'township_id' => $assignedWard->township_id,
                'ward_id' => $otherTownshipWard->id,
            ])
            ->assertRedirect(route('child-registrations.index'));

        $this->assertDatabaseHas('child_registrations', [
            'parent_user_id' => $parent->id,
            'child_name' => 'Wrong Village Child',
            'ward_id' => $assignedWard->id,
        ]);

        $this->actingAs($parent)
            ->post(route('child-registrations.store'), [
                'child_name' => 'Incomplete Vaccination Child',
                'date_of_birth' => today()->subYears(2)->toDateString(),
                'prior_vaccinations' => [[
                    'vaccine_id' => $vaccine->vaccine_id,
                ]],
            ])
            ->assertSessionHasErrors('prior_vaccinations.0.dose_number');

        $this->actingAs($parent)
            ->post(route('child-registrations.store'), [
                'child_name' => 'My Child',
                'date_of_birth' => today()->subYears(2)->toDateString(),
                'birth_weight' => '3.25',
                'birth_registration_number' => 'BR-2026-001',
                'prior_vaccinations' => [[
                    'vaccine_id' => $vaccine->vaccine_id,
                    'dose_number' => 2,
                ]],
            ])
            ->assertRedirect(route('child-registrations.index'))
            ->assertSessionHas('success');

        $registration = ChildRegistration::query()
            ->where('parent_user_id', $parent->id)
            ->where('child_name', 'My Child')
            ->firstOrFail();
        $this->assertSame(ChildRegistration::STATUS_PENDING, $registration->status);
        $this->assertSame('BR-2026-001', $registration->birth_registration_number);
        $this->assertDatabaseHas('child_registration_vaccinations', [
            'registration_id' => $registration->registration_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 2,
            'reported_administered_at' => null,
        ]);

        $this->actingAs($parent)
            ->get(route('child-registrations.index'))
            ->assertOk()
            ->assertSee('My Child')
            ->assertSee('Parent Reported BCG')
            ->assertSee('Dose 2')
            ->assertDontSee('Another Parent Child');

    }

    public function test_parent_registration_requires_a_profile_address_with_a_village(): void
    {
        [, $parent, $assignedWard] = $this->createUsersAndWards();
        $parent->addresses()->delete();

        $this->actingAs($parent)
            ->post(route('child-registrations.store'), [
                'child_name' => 'Child Without Profile Address',
                'date_of_birth' => today()->subYears(2)->toDateString(),
                'ward_id' => $assignedWard->id,
            ])
            ->assertSessionHasErrors('ward_id');

        $this->assertDatabaseMissing('child_registrations', [
            'parent_user_id' => $parent->id,
            'child_name' => 'Child Without Profile Address',
        ]);
    }

    public function test_health_worker_can_request_correction_and_verify_only_assigned_village_submissions(): void
    {
        [$worker, $parent, $assignedWard, $otherWard] = $this->createUsersAndWards();
        $registration = ChildRegistration::create([
            'parent_user_id' => $parent->id,
            'ward_id' => $assignedWard->id,
            'child_name' => 'Child To Verify',
            'date_of_birth' => today()->subYears(3)->toDateString(),
            'status' => ChildRegistration::STATUS_PENDING,
        ]);
        $outsideRegistration = ChildRegistration::create([
            'parent_user_id' => User::factory()->create()->id,
            'ward_id' => $otherWard->id,
            'child_name' => 'Outside Child',
            'date_of_birth' => today()->subYears(4)->toDateString(),
            'status' => ChildRegistration::STATUS_PENDING,
        ]);

        $this->actingAs($worker)
            ->get(route('role.children.index', ['roleSlug' => 'health-worker', 'tab' => 'pending']))
            ->assertOk()
            ->assertSee('Child To Verify')
            ->assertDontSee('Outside Child')
            ->assertSee('Pending Verification');

        $this->actingAs($worker)
            ->get(route('role.children.registrations.show', ['roleSlug' => 'health-worker', 'childRegistration' => $registration]))
            ->assertOk()
            ->assertSee('Submitted Child Information')
            ->assertDontSee('Request a Correction')
            ->assertSee('Verify Registration');

        $this->actingAs($worker)
            ->post(route('role.children.registrations.correction', ['roleSlug' => 'health-worker', 'childRegistration' => $registration]), [
                'correction_note' => 'Please confirm the date of birth.',
            ])
            ->assertRedirect(route('role.children.index', ['roleSlug' => 'health-worker']));

        $this->assertDatabaseHas('child_registrations', [
            'registration_id' => $registration->registration_id,
            'status' => ChildRegistration::STATUS_CORRECTION_REQUESTED,
            'correction_note' => 'Please confirm the date of birth.',
        ]);

        $this->actingAs($parent)
            ->get(route('child-registrations.edit', ['childRegistration' => $registration]))
            ->assertOk()
            ->assertSee('Please confirm the date of birth.')
            ->assertSee('Save and Resubmit');

        $this->actingAs($parent)
            ->put(route('child-registrations.update', ['childRegistration' => $registration]), [
                'child_name' => 'Corrected Child Name',
                'date_of_birth' => today()->subYears(3)->toDateString(),
            ])
            ->assertRedirect(route('child-registrations.index'));

        $this->actingAs($worker)
            ->post(route('role.children.registrations.verify', ['roleSlug' => 'health-worker', 'childRegistration' => $registration]))
            ->assertRedirect(route('role.children.index', ['roleSlug' => 'health-worker', 'tab' => 'children']));

        $registration->refresh();
        $this->assertSame(ChildRegistration::STATUS_VERIFIED, $registration->status);
        $this->assertDatabaseHas('children', [
            'child_id' => $registration->child_id,
            'full_name' => 'Corrected Child Name',
        ]);
        $this->assertDatabaseHas('user_addresses', [
            'user_id' => $parent->id,
            'ward_id' => $assignedWard->id,
            'is_active' => true,
        ]);

        $this->actingAs($worker)
            ->get(route('role.children.index', ['roleSlug' => 'health-worker', 'tab' => 'children']))
            ->assertOk()
            ->assertSee('Corrected Child Name')
            ->assertDontSee('Outside Child');

        $this->actingAs($worker)
            ->get(route('role.children.registrations.show', ['roleSlug' => 'health-worker', 'childRegistration' => $outsideRegistration]))
            ->assertNotFound();

        $this->assertSame(1, Child::query()->count());
    }

    public function test_health_worker_can_review_parent_reported_vaccination_details(): void
    {
        [$worker, $parent, $assignedWard] = $this->createUsersAndWards();
        $vaccine = Vaccine::create([
            'vaccine_name' => 'Reported BCG',
            'is_active' => true,
        ]);
        $registration = ChildRegistration::create([
            'parent_user_id' => $parent->id,
            'ward_id' => $assignedWard->id,
            'child_name' => 'Reported Vaccination Child',
            'date_of_birth' => today()->subYears(2)->toDateString(),
            'status' => ChildRegistration::STATUS_PENDING,
        ]);
        $registration->priorVaccinations()->create([
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 2,
        ]);

        $this->actingAs($worker)
            ->get(route('role.children.registrations.show', [
                'roleSlug' => 'health-worker',
                'childRegistration' => $registration,
            ]))
            ->assertOk()
            ->assertSee('Reported BCG')
            ->assertSee('Dose 2')
            ->assertDontSee('Request a Correction')
            ->assertSee('Verify Registration')
            ->assertSee('Health Worker-confirmed administration date')
            ->assertSee('official vaccination history');
    }

    public function test_verified_prior_dose_drives_catch_up_schedule_using_approved_minimum_interval(): void
    {
        [$worker, $parent, $assignedWard] = $this->createUsersAndWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'Catch-up Vaccine', 'is_active' => true]);
        ImmunizationGuideline::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_name' => 'Catch-up Vaccine Dose 1',
            'version' => 'test',
            'dose_number' => 1,
            'recommended_age_days' => 0,
            'is_active' => true,
        ]);
        ImmunizationGuideline::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_name' => 'Catch-up Vaccine Dose 2',
            'version' => 'test',
            'dose_number' => 2,
            'recommended_age_days' => 30,
            'minimum_age_days' => 60,
            'minimum_interval_days' => 28,
            'is_active' => true,
        ]);

        $registration = ChildRegistration::create([
            'parent_user_id' => $parent->id,
            'ward_id' => $assignedWard->id,
            'child_name' => 'Catch-up Child',
            'date_of_birth' => today()->subDays(100)->toDateString(),
            'status' => ChildRegistration::STATUS_PENDING,
        ]);
        $priorVaccination = $registration->priorVaccinations()->create([
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'reported_administered_at' => today()->subDays(10)->toDateString(),
        ]);

        $this->actingAs($worker)
            ->post(route('role.children.registrations.verify', [
                'roleSlug' => 'health-worker',
                'childRegistration' => $registration,
            ]), [
                'confirm_previous_vaccinations' => '1',
                'verified_dose_dates' => [
                    $priorVaccination->getKey() => today()->subDays(10)->toDateString(),
                ],
            ])
            ->assertRedirect(route('role.children.index', ['roleSlug' => 'health-worker', 'tab' => 'children']));

        $registration->refresh();
        $this->assertDatabaseHas('vaccination_records', [
            'child_id' => $registration->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'administered_by_user_id' => null,
            'record_source' => VaccinationRecord::SOURCE_PARENT_REPORTED_VERIFIED,
        ]);
        $this->assertDatabaseMissing('vaccination_schedules', [
            'child_id' => $registration->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
        ]);
        $catchUpSchedule = VaccinationSchedule::query()
            ->where('child_id', $registration->child_id)
            ->where('vaccine_id', $vaccine->vaccine_id)
            ->where('dose_number', 2)
            ->firstOrFail();
        $this->assertSame(today()->addDays(18)->toDateString(), $catchUpSchedule->due_date->toDateString());
        $this->assertFalse($catchUpSchedule->requires_manual_review);
        $this->assertDatabaseHas('vaccination_schedules', [
            'child_id' => $registration->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 2,
            'requires_manual_review' => false,
        ]);
    }

    public function test_catch_up_dose_without_approved_minimum_rules_is_created_for_manual_review(): void
    {
        [$worker, $parent, $assignedWard] = $this->createUsersAndWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'Review Vaccine', 'is_active' => true]);
        ImmunizationGuideline::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_name' => 'Review Vaccine Dose 1',
            'version' => 'test',
            'dose_number' => 1,
            'recommended_age_days' => 0,
            'is_active' => true,
        ]);
        ImmunizationGuideline::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_name' => 'Review Vaccine Dose 2',
            'version' => 'test',
            'dose_number' => 2,
            'recommended_age_days' => 30,
            'is_active' => true,
        ]);
        $registration = ChildRegistration::create([
            'parent_user_id' => $parent->id,
            'ward_id' => $assignedWard->id,
            'child_name' => 'Manual Review Catch-up Child',
            'date_of_birth' => today()->subDays(100)->toDateString(),
            'status' => ChildRegistration::STATUS_PENDING,
        ]);
        $priorVaccination = $registration->priorVaccinations()->create([
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'reported_administered_at' => today()->subDays(10)->toDateString(),
        ]);

        $this->actingAs($worker)
            ->post(route('role.children.registrations.verify', [
                'roleSlug' => 'health-worker',
                'childRegistration' => $registration,
            ]), [
                'confirm_previous_vaccinations' => '1',
                'verified_dose_dates' => [
                    $priorVaccination->getKey() => today()->subDays(10)->toDateString(),
                ],
            ])
            ->assertRedirect(route('role.children.index', ['roleSlug' => 'health-worker', 'tab' => 'children']));

        $this->assertDatabaseHas('vaccination_schedules', [
            'child_id' => $registration->fresh()->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 2,
            'due_date' => null,
            'requires_manual_review' => true,
        ]);
        $this->actingAs($worker)
            ->get(route('role.children.index', ['roleSlug' => 'health-worker', 'tab' => 'children']))
            ->assertOk()
            ->assertSee('Manual Review')
            ->assertSee('Manual Review Catch-up Child');
    }

    public function test_children_list_matches_assigned_villages_and_vaccination_statuses(): void
    {
        [$worker, $parent, $assignedWard, $otherWard] = $this->createUsersAndWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'Child List Vaccine', 'is_active' => true]);
        $this->createChildForParent($parent, $assignedWard, 'Up To Date Child');
        $dueChild = $this->createChildForParent($parent, $assignedWard, 'Due Child');
        $overdueChild = $this->createChildForParent($parent, $assignedWard, 'Overdue Child');
        $outsideParent = User::factory()->create();
        UserAddress::create([
            'user_id' => $outsideParent->id,
            'ward_id' => $otherWard->id,
            'assigned_at' => today()->toDateString(),
            'is_active' => true,
        ]);
        $outsideChild = $this->createChildForParent($outsideParent, $otherWard, 'Outside Assigned Village');

        foreach ([
            [$dueChild, today()->addDays(5)],
            [$overdueChild, today()->subDays(2)],
            [$outsideChild, today()->addDays(5)],
        ] as [$child, $dueDate]) {
            VaccinationSchedule::create([
                'child_id' => $child->child_id,
                'vaccine_id' => $vaccine->vaccine_id,
                'dose_number' => 1,
                'due_date' => $dueDate->toDateString(),
            ]);
        }

        $this->actingAs($worker)
            ->get(route('role.children.index', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertSee('Children List')
            ->assertSee('Your Assigned Villages')
            ->assertSee('CH-'.str_pad((string) $dueChild->child_id, 3, '0', STR_PAD_LEFT))
            ->assertSee('Up To Date Child')
            ->assertSee('Due Child')
            ->assertSee('Overdue Child')
            ->assertDontSee('Outside Assigned Village')
            ->assertSee('data-metric="total-children" data-value="3"', false)
            ->assertSee('data-metric="up-to-date" data-value="1"', false)
            ->assertSee('data-metric="due" data-value="1"', false)
            ->assertSee('data-metric="overdue" data-value="1"', false);

        $this->actingAs($worker)
            ->get(route('role.children.index', ['roleSlug' => 'health-worker', 'status' => 'due']))
            ->assertOk()
            ->assertSee('Due Child')
            ->assertDontSee('Up To Date Child')
            ->assertDontSee('Overdue Child')
            ->assertDontSee('Outside Assigned Village');

        $this->actingAs($worker)
            ->get(route('role.children.index', [
                'roleSlug' => 'health-worker',
                'search' => 'CH-'.str_pad((string) $overdueChild->child_id, 3, '0', STR_PAD_LEFT),
            ]))
            ->assertOk()
            ->assertSee('Overdue Child')
            ->assertDontSee('Due Child')
            ->assertDontSee('Outside Assigned Village');

        $this->actingAs($worker)
            ->get(route('role.children.records.show', ['roleSlug' => 'health-worker', 'child' => $dueChild]))
            ->assertOk()
            ->assertSee('Child Details')
            ->assertSee('Due Child')
            ->assertSee('Vaccination Schedule');

        $this->actingAs($worker)
            ->get(route('role.children.records.show', ['roleSlug' => 'health-worker', 'child' => $outsideChild]))
            ->assertNotFound();
    }

    public function test_health_worker_can_open_assigned_children_list_and_details(): void
    {
        [$worker, $parent, $assignedWard] = $this->createUsersAndWards();
        $child = $this->createChildForParent($parent, $assignedWard, 'Assigned Child Details');
        $parent->userAddresses()
            ->where('ward_id', $assignedWard->id)
            ->update(['address_detail' => 'House 23, Kan Street, near the clinic']);
        $parent->addresses()
            ->where('ward_id', $assignedWard->id)
            ->update(['landmark' => 'Legacy landmark duplicate']);
        $child->update(['village_name' => 'Old village detail duplicate']);

        $this->actingAs($worker)
            ->get(route('role.children.index', ['roleSlug' => 'health-worker', 'tab' => 'children']))
            ->assertOk()
            ->assertSee('Assigned Child Details');

        $this->actingAs($worker)
            ->get(route('role.children.records.show', ['roleSlug' => 'health-worker', 'child' => $child]))
            ->assertOk()
            ->assertSee('Assigned Child Details')
            ->assertSee('House 23, Kan Street, near the clinic')
            ->assertDontSee('Legacy landmark duplicate')
            ->assertDontSee('Old village detail duplicate');
    }

    public function test_child_profile_displays_printable_vaccination_card_rows_and_record_sources(): void
    {
        [$worker, $parent, $assignedWard] = $this->createUsersAndWards();
        $child = $this->createChildForParent($parent, $assignedWard, 'Vaccination Card Child');
        $genderCategory = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'gender'],
            ['name' => 'Gender', 'is_active' => true]
        );
        $gender = MasterDataItem::create([
            'master_data_category_id' => $genderCategory->id,
            'key' => 'female',
            'value' => 'Female',
            'label' => 'Female',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $child->update(['sex_value_id' => $gender->id, 'birth_weight' => '3.25']);

        $createVaccineAndGuideline = static function (string $name, ?int $days, ?int $months): array {
            $vaccine = Vaccine::create(['vaccine_name' => $name, 'is_active' => true]);
            $guideline = ImmunizationGuideline::create([
                'vaccine_id' => $vaccine->vaccine_id,
                'guideline_name' => $name.' Dose 1',
                'version' => 'test',
                'dose_number' => 1,
                'recommended_age_days' => $days,
                'recommended_age_months' => $months,
                'is_active' => true,
            ]);

            return [$vaccine, $guideline];
        };

        [$parentReportedVaccine] = $createVaccineAndGuideline('Card Parent Vaccine', 0, null);
        [$administeredVaccine] = $createVaccineAndGuideline('Card Administered Vaccine', 0, null);
        [$historicalVaccine] = $createVaccineAndGuideline('Card Historical Vaccine', 270, null);
        [$dueVaccine, $dueGuideline] = $createVaccineAndGuideline('Card Due Vaccine', null, 2);
        [$upcomingVaccine, $upcomingGuideline] = $createVaccineAndGuideline('Card Upcoming Vaccine', null, 2);
        [$overdueVaccine, $overdueGuideline] = $createVaccineAndGuideline('Card Overdue Vaccine', null, 9);
        $administeredSchedule = VaccinationSchedule::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $administeredVaccine->vaccine_id,
            'dose_number' => 1,
            'due_date' => $child->date_of_birth->toDateString(),
            'completed_at' => today()->subDays(20),
        ]);

        foreach ([
            [$dueVaccine, $dueGuideline, today()],
            [$upcomingVaccine, $upcomingGuideline, today()->addDay()],
            [$overdueVaccine, $overdueGuideline, today()->subDay()],
        ] as [$vaccine, $guideline, $dueDate]) {
            VaccinationSchedule::create([
                'child_id' => $child->child_id,
                'vaccine_id' => $vaccine->vaccine_id,
                'guideline_id' => $guideline->guideline_id,
                'dose_number' => 1,
                'due_date' => $dueDate->toDateString(),
                'requires_manual_review' => false,
            ]);
        }

        foreach ([
            [
                'vaccine_id' => $parentReportedVaccine->vaccine_id,
                'administered_at' => today()->subDays(30),
                'administered_by_user_id' => null,
                'verified_by_user_id' => $worker->id,
                'record_source' => VaccinationRecord::SOURCE_PARENT_REPORTED_VERIFIED,
            ],
            [
                'vaccine_id' => $administeredVaccine->vaccine_id,
                'schedule_id' => $administeredSchedule->schedule_id,
                'administered_at' => today()->subDays(20),
                'administered_by_user_id' => $worker->id,
                'verified_by_user_id' => null,
                'record_source' => VaccinationRecord::SOURCE_ADMINISTERED,
            ],
            [
                'vaccine_id' => $historicalVaccine->vaccine_id,
                'administered_at' => today()->subDays(10),
                'administered_by_user_id' => null,
                'verified_by_user_id' => null,
                'record_source' => VaccinationRecord::SOURCE_HEALTH_WORKER_REPORTED,
            ],
        ] as $record) {
            VaccinationRecord::create([
                ...$record,
                'child_id' => $child->child_id,
                'dose_number' => 1,
                'created_at' => now(),
            ]);
        }

        $this->actingAs($worker)
            ->get(route('role.children.records.show', [
                'roleSlug' => 'health-worker',
                'child' => $child,
            ]))
            ->assertOk()
            ->assertSee('Print Vaccination Card')
            ->assertSee('Child Health Record')
            ->assertSee('Vaccination Card Child')
            ->assertSee('Female')
            ->assertSee('Age')
            ->assertSee('3.25 lbs')
            ->assertSee('Age group')
            ->assertSee('Scheduled vaccination date')
            ->assertSee('Actual vaccination date')
            ->assertSee('size: A4 landscape', false)
            ->assertSee('Card Parent Vaccine')
            ->assertSee('Parent-reported; verified by '.$worker->name)
            ->assertSee('Card Administered Vaccine')
            ->assertSee('Health-worker administered: '.$worker->name)
            ->assertSee('Card Historical Vaccine')
            ->assertSee('Historical dose recorded by Health Worker')
            ->assertSee(today()->subDays(30)->format('d M Y'))
            ->assertSee('Due')
            ->assertSee('Upcoming')
            ->assertSee('Overdue')
            ->assertSee('bg-emerald-50 text-emerald-700 ring-emerald-200', false)
            ->assertSee('bg-amber-50 text-amber-800 ring-amber-200', false)
            ->assertSee('bg-rose-50 text-rose-700 ring-rose-200', false)
            ->assertSee('bg-sky-50 text-sky-700 ring-sky-200', false)
            ->assertSee('rowspan="2"', false);
    }

    public function test_child_detail_includes_village_name_when_no_house_address_detail_is_recorded(): void
    {
        [$worker, $parent, $assignedWard] = $this->createUsersAndWards();
        $child = $this->createChildForParent($parent, $assignedWard, 'Child With Village Detail');
        $child->update(['village_name' => 'Myo Thit']);

        $this->actingAs($worker)
            ->get(route('role.children.records.show', [
                'roleSlug' => 'health-worker',
                'child' => $child,
            ]))
            ->assertOk()
            ->assertSee('Myo Thit · '.$assignedWard->name);
    }

    public function test_health_worker_can_register_a_child_in_an_assigned_village(): void
    {
        [$worker, , $assignedWard, $otherWard] = $this->createUsersAndWards();
        $vaccine = Vaccine::create([
            'vaccine_name' => 'Health Worker History Vaccine',
            'is_active' => true,
        ]);
        ImmunizationGuideline::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_name' => 'Health Worker History Dose 1',
            'version' => 'test',
            'dose_number' => 1,
            'recommended_age_days' => 0,
            'is_active' => true,
        ]);
        ImmunizationGuideline::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_name' => 'Health Worker History Dose 2',
            'version' => 'test',
            'dose_number' => 2,
            'recommended_age_days' => 30,
            'minimum_age_days' => 60,
            'minimum_interval_days' => 28,
            'is_active' => true,
        ]);
        $genderCategory = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'gender'],
            ['name' => 'Gender', 'is_active' => true]
        );
        $gender = MasterDataItem::create([
            'master_data_category_id' => $genderCategory->id,
            'key' => 'female',
            'value' => 'Female',
            'label' => 'Female',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($worker)
            ->withSession(['_old_input' => [
                'township_id' => (string) $assignedWard->township_id,
                'ward_id' => (string) $assignedWard->id,
            ]])
            ->get(route('role.children.create', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertSee('Register New Child')
            ->assertSee('Step 1 of 2: Child & Guardian Details')
            ->assertSee("Child's Personal Details", false)
            ->assertSee('Parent / Guardian Name')
            ->assertSee('Relationship to Child')
            ->assertSee('Decrease birth weight')
            ->assertSee('Increase birth weight')
            ->assertSee('Previous Vaccinations')
            ->assertSee('Parent / Guardian Contact')
            ->assertSee('Location & Village Assignment')
            ->assertSee('Add Dose Record')
            ->assertSee('Fields marked with')
            ->assertSee('Health Worker History Vaccine')
            ->assertSee('Village Tract')
            ->assertSee('name="village_name"', false)
            ->assertSee('Enter village name')
            ->assertSee('id="township-combobox"', false)
            ->assertSee('id="village-tract-combobox"', false)
            ->assertSee('role="combobox"', false)
            ->assertSee('role="listbox"', false)
            ->assertSee('value="'.$assignedWard->township->name.'"', false)
            ->assertSee('value="'.$assignedWard->name.'"', false)
            ->assertDontSee('id="township_text"', false)
            ->assertDontSee('id="village_tract_text"', false)
            ->assertSee('md:grid-cols-2', false)
            ->assertDontSee('Parent / Guardian Information')
            ->assertDontSee('Other Child Village');

        $this->actingAs($worker)
            ->post(route('role.children.store', ['roleSlug' => 'health-worker']), [
                'child_name' => 'Directly Registered Child',
                'sex_value_id' => $gender->id,
                'date_of_birth' => today()->subYears(2)->toDateString(),
                'birth_weight' => '3.25',
                'place_of_birth' => 'Village Clinic',
                'household_id' => 'FAMILY-27',
                'guardian_name' => 'Guardian Example',
                'relationship' => 'Mother',
                'guardian_phone' => '09123456789',
                'guardian_email' => 'guardian@example.test',
                'township_id' => $assignedWard->township_id,
                'ward_id' => $assignedWard->id,
                'village_name' => 'Myo Thit',
                'prior_vaccinations' => [[
                    'vaccine_id' => $vaccine->vaccine_id,
                    'dose_number' => 1,
                    'administered_at' => today()->subDays(10)->toDateString(),
                ]],
            ])
            ->assertRedirect(route('role.children.index', ['roleSlug' => 'health-worker', 'tab' => 'children']))
            ->assertSessionHas('success');

        $guardian = Guardian::query()->where('full_name', 'Guardian Example')->firstOrFail();
        $child = Child::query()->where('guardian_id', $guardian->guardian_id)->firstOrFail();

        $this->assertNull($guardian->user_id);
        $this->assertSame($assignedWard->id, $guardian->ward_id);
        $this->assertSame('Mother', $guardian->relationship_note);
        $this->assertSame('FAMILY-27', $child->household_id);
        $this->assertSame('Myo Thit', $child->village_name);
        $this->assertSame($worker->id, $child->registered_by_user_id);
        $this->assertSame('3.25', $child->birth_weight);
        $this->assertDatabaseHas('vaccination_records', [
            'child_id' => $child->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'administered_at' => today()->subDays(10)->startOfDay()->toDateTimeString(),
            'administered_by_user_id' => null,
            'record_source' => VaccinationRecord::SOURCE_HEALTH_WORKER_REPORTED,
        ]);
        $this->assertDatabaseMissing('vaccination_schedules', [
            'child_id' => $child->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
        ]);
        $catchUpSchedule = VaccinationSchedule::query()
            ->where('child_id', $child->child_id)
            ->where('vaccine_id', $vaccine->vaccine_id)
            ->where('dose_number', 2)
            ->firstOrFail();
        $this->assertSame(today()->addDays(18)->toDateString(), $catchUpSchedule->due_date->toDateString());
        $this->assertFalse($catchUpSchedule->requires_manual_review);

        $this->actingAs($worker)
            ->get(route('role.children.index', ['roleSlug' => 'health-worker', 'tab' => 'children']))
            ->assertOk()
            ->assertSee('Directly Registered Child')
            ->assertSee('Guardian Example')
            ->assertSee('Myo Thit · '.$assignedWard->name);

        $this->actingAs($worker)
            ->get(route('role.dashboard', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertSee('data-metric="total-children" data-value="1"', false);

        $this->actingAs($worker)
            ->get(route('role.my-villages.index', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertSee('data-metric="total-children" data-value="1"', false);

        $this->actingAs($worker)
            ->get(route('role.children.records.show', ['roleSlug' => 'health-worker', 'child' => $child]))
            ->assertOk()
            ->assertSee('Guardian Example')
            ->assertSee('Myo Thit · '.$assignedWard->name)
            ->assertSee('Historical dose recorded by Health Worker during registration')
            ->assertSee('Health Worker History Vaccine')
            ->assertSee('09123456789');

        $this->actingAs($worker)
            ->post(route('role.children.store', ['roleSlug' => 'health-worker']), [
                'child_name' => 'Outside Assignment Child',
                'sex_value_id' => $gender->id,
                'date_of_birth' => today()->subYears(2)->toDateString(),
                'guardian_name' => 'Outside Guardian',
                'relationship' => 'Mother',
                'guardian_phone' => '09123456789',
                'township_id' => $otherWard->township_id,
                'ward_id' => $otherWard->id,
            ])
            ->assertSessionHasErrors('ward_id');

        $this->assertDatabaseMissing('children', ['full_name' => 'Outside Assignment Child']);
    }

    public function test_health_worker_must_enter_a_date_for_each_previous_dose(): void
    {
        [$worker, , $assignedWard] = $this->createUsersAndWards();
        $genderCategory = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'gender'],
            ['name' => 'Gender', 'is_active' => true]
        );
        $gender = MasterDataItem::create([
            'master_data_category_id' => $genderCategory->id,
            'key' => 'female',
            'value' => 'Female',
            'label' => 'Female',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $vaccine = Vaccine::create([
            'vaccine_name' => 'Required Date Vaccine',
            'is_active' => true,
        ]);

        $this->actingAs($worker)
            ->post(route('role.children.store', ['roleSlug' => 'health-worker']), [
                'child_name' => 'Missing Previous Dose Date Child',
                'sex_value_id' => $gender->id,
                'date_of_birth' => today()->subYears(2)->toDateString(),
                'guardian_name' => 'Guardian Example',
                'relationship' => 'Mother',
                'guardian_phone' => '09123456789',
                'township_id' => $assignedWard->township_id,
                'ward_id' => $assignedWard->id,
                'prior_vaccinations' => [[
                    'vaccine_id' => $vaccine->vaccine_id,
                    'dose_number' => 1,
                ]],
            ])
            ->assertSessionHasErrors('prior_vaccinations.0.administered_at');

        $this->assertDatabaseMissing('children', [
            'full_name' => 'Missing Previous Dose Date Child',
        ]);
        $this->assertDatabaseCount('vaccination_records', 0);
    }

    public function test_non_health_worker_role_cannot_open_child_management(): void
    {
        $role = Role::create(['name' => 'Community Member', 'guard_name' => 'web']);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->get('/community-member/children')
            ->assertForbidden();
    }

    public function test_parent_cannot_update_another_parents_registration_or_register_an_adult_as_a_child(): void
    {
        [, $parent, $assignedWard] = $this->createUsersAndWards();
        $otherParent = User::factory()->create();
        $registration = ChildRegistration::create([
            'parent_user_id' => $otherParent->id,
            'ward_id' => $assignedWard->id,
            'child_name' => 'Private Child',
            'date_of_birth' => today()->subYears(4)->toDateString(),
            'status' => ChildRegistration::STATUS_CORRECTION_REQUESTED,
        ]);

        $this->actingAs($parent)
            ->get(route('child-registrations.edit', ['childRegistration' => $registration]))
            ->assertNotFound();

        $this->actingAs($parent)
            ->post(route('child-registrations.store'), [
                'child_name' => 'Adult Record',
                'date_of_birth' => today()->subYears(25)->toDateString(),
            ])
            ->assertSessionHasErrors('date_of_birth');

    }

    /**
     * @return array{User, User, Ward, Ward}
     */
    private function createUsersAndWards(): array
    {
        $statusCategory = MasterDataCategory::query()->firstOrCreate(
            ['key' => 'status'],
            ['name' => 'Status', 'is_active' => true]
        );
        MasterDataItem::query()->firstOrCreate(
            [
                'master_data_category_id' => $statusCategory->id,
                'key' => 'planned',
            ],
            [
                'value' => 'Planned',
                'label' => 'Planned',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $role = Role::create(['name' => 'Health Worker', 'guard_name' => 'web']);
        $worker = User::factory()->create(['email_verified_at' => now()]);
        $worker->assignRole($role);
        $parent = User::factory()->create();

        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $state = State::create([
            'country_id' => $country->id,
            'source_id' => 'child-management-state',
            'name' => 'Child Management State',
        ]);
        $district = District::create([
            'state_id' => $state->id,
            'source_id' => 'child-management-district',
            'name' => 'Child Management District',
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'source_id' => 'child-management-township',
            'name' => 'Child Management Township',
        ]);
        $assignedWard = $township->wards()->create([
            'source_id' => 'child-management-assigned',
            'name' => 'Assigned Child Village',
        ]);
        $otherWard = $township->wards()->create([
            'source_id' => 'child-management-other',
            'name' => 'Other Child Village',
        ]);

        HealthWorkerAssignment::create([
            'health_worker_id' => $worker->id,
            'ward_id' => $assignedWard->id,
            'assigned_at' => today()->toDateString(),
            'is_active' => true,
        ]);
        UserAddress::create([
            'user_id' => $parent->id,
            'ward_id' => $assignedWard->id,
            'assigned_at' => today()->toDateString(),
            'is_active' => true,
        ]);
        $parent->addresses()->create([
            'country_id' => $country->id,
            'state_id' => $state->id,
            'district_id' => $district->id,
            'township_id' => $township->id,
            'ward_id' => $assignedWard->id,
            'is_default' => true,
        ]);

        return [$worker, $parent, $assignedWard, $otherWard];
    }

    private function createChildForParent(User $parent, Ward $ward, string $name): Child
    {
        $guardian = Guardian::firstOrCreate(['user_id' => $parent->id]);

        if (! $parent->userAddresses()->where('ward_id', $ward->id)->where('is_active', true)->exists()) {
            UserAddress::create([
                'user_id' => $parent->id,
                'ward_id' => $ward->id,
                'assigned_at' => today()->toDateString(),
                'is_active' => true,
            ]);
        }

        return Child::create([
            'guardian_id' => $guardian->guardian_id,
            'full_name' => $name,
            'date_of_birth' => today()->subYears(2)->toDateString(),
        ]);
    }
}
