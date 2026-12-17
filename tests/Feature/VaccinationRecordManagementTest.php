<?php

namespace Tests\Feature;

use App\Models\Child;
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
use App\Models\VaccinationRecord;
use App\Models\VaccinationSchedule;
use App\Models\Vaccine;
use App\Models\VaccineStock;
use App\Models\VaccineStockBatch;
use App\Models\VillageVaccineStock;
use App\Models\Ward;
use Database\Seeders\MasterDataCategorySeeder;
use Database\Seeders\MasterDataItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VaccinationRecordManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_shows_only_assigned_children_and_all_active_vaccines(): void
    {
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();
        $this->createChild($assignedWard, 'Assigned Child');
        $this->createChild($otherWard, 'Outside Child');
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $this->createStockBatch($vaccine, 'BCG-IN-STOCK', today()->addYear(), 2);
        Vaccine::create(['vaccine_name' => 'OPV', 'is_active' => true]);

        $this->actingAs($worker)
            ->get(route('role.vaccination-records.create', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertSee('Add Vaccination Record')
            ->assertSee('Assigned Child')
            ->assertDontSee('Outside Child')
            ->assertSee('BCG')
            ->assertSee('OPV');
    }

    public function test_saving_a_record_consumes_earliest_expiring_stock_and_completes_matching_schedule(): void
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $child = $this->createChild($assignedWard, 'Assigned Child');
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $laterBatch = $this->createStockBatch($vaccine, 'BCG-LATER', today()->addYears(2), 3);
        $earlierBatch = $this->createStockBatch($vaccine, 'BCG-SOONER', today()->addYear(), 1);
        $laterVillageStock = VillageVaccineStock::create([
            'village_id' => $assignedWard->id,
            'batch_id' => $laterBatch->batch_id,
            'quantity_on_hand' => 3,
        ]);
        $earlierVillageStock = VillageVaccineStock::create([
            'village_id' => $assignedWard->id,
            'batch_id' => $earlierBatch->batch_id,
            'quantity_on_hand' => 1,
        ]);
        $schedule = VaccinationSchedule::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'due_date' => today(),
        ]);

        $this->actingAs($worker)
            ->post(route('role.vaccination-records.store', ['roleSlug' => 'health-worker']), [
                'child_id' => $child->child_id,
                'vaccine_id' => $vaccine->vaccine_id,
                'dose_number' => 1,
                'administered_at' => today()->toDateString(),
            ])
            ->assertRedirect(route('role.vaccination-records.index', ['roleSlug' => 'health-worker']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Vaccination record saved successfully.');

        $this->assertDatabaseHas('vaccination_records', [
            'child_id' => $child->child_id,
            'batch_id' => $earlierBatch->batch_id,
            'schedule_id' => $schedule->schedule_id,
            'administered_by_user_id' => $worker->id,
        ]);
        $this->assertDatabaseHas('village_vaccine_stock', [
            'village_stock_id' => $earlierVillageStock->village_stock_id,
            'quantity_on_hand' => 0,
        ]);
        $this->assertDatabaseHas('village_vaccine_stock', [
            'village_stock_id' => $laterVillageStock->village_stock_id,
            'quantity_on_hand' => 3,
        ]);
        $this->assertDatabaseHas('vaccine_stock', [
            'batch_id' => $earlierBatch->batch_id,
            'quantity_on_hand' => 1,
        ]);
        $this->assertDatabaseHas('vaccine_stock_transactions', [
            'village_id' => $assignedWard->id,
            'reference_type' => 'vaccination_record',
            'reference_id' => VaccinationRecord::query()->value('record_id'),
            'quantity_change' => -1,
        ]);
        $this->assertNotNull($schedule->fresh()->completed_at);
    }

    public function test_saving_rejects_children_outside_assignments_and_vaccines_without_stock(): void
    {
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();
        $assignedChild = $this->createChild($assignedWard, 'Assigned Child');
        $outsideChild = $this->createChild($otherWard, 'Outside Child');
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);

        $this->actingAs($worker)
            ->post(route('role.vaccination-records.store', ['roleSlug' => 'health-worker']), [
                'child_id' => $outsideChild->child_id,
                'vaccine_id' => $vaccine->vaccine_id,
                'dose_number' => 1,
                'administered_at' => today()->toDateString(),
            ])
            ->assertNotFound();

        $this->actingAs($worker)
            ->from(route('role.vaccination-records.create', ['roleSlug' => 'health-worker']))
            ->post(route('role.vaccination-records.store', ['roleSlug' => 'health-worker']), [
                'child_id' => $assignedChild->child_id,
                'vaccine_id' => $vaccine->vaccine_id,
                'dose_number' => 1,
                'administered_at' => today()->toDateString(),
            ])
            ->assertRedirect(route('role.vaccination-records.create', ['roleSlug' => 'health-worker']))
            ->assertSessionHasErrors('vaccine_id');

        $this->assertDatabaseCount('vaccination_records', 0);
    }

    public function test_health_worker_can_view_filter_and_export_records_for_assigned_villages_only(): void
    {
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();
        $bcg = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $opv = Vaccine::create(['vaccine_name' => 'OPV', 'is_active' => true]);
        $this->createRecord($worker, $assignedWard, $bcg, 'Aung Aung', true);
        $this->createRecord($worker, $assignedWard, $opv, 'Su Su');
        $this->createRecord($worker, $otherWard, $bcg, 'Outside Child');
        $historicalChild = $this->createChild($assignedWard, 'History Only Child');
        VaccinationRecord::create([
            'child_id' => $historicalChild->child_id,
            'vaccine_id' => $bcg->vaccine_id,
            'dose_number' => 1,
            'administered_at' => today()->subMonth(),
            'administered_by_user_id' => null,
            'record_source' => VaccinationRecord::SOURCE_HEALTH_WORKER_REPORTED,
        ]);

        $this->actingAs($worker)
            ->get(route('role.vaccination-records.index', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertSee('Vaccination Records')
            ->assertSee('CH-00001')
            ->assertSee('Aung Aung')
            ->assertSee('Su Su')
            ->assertDontSee('Outside Child')
            ->assertDontSee('History Only Child')
            ->assertSee('Assigned Village')
            ->assertSee('All Vaccines')
            ->assertSee('Completed')
            ->assertSee('Verification Filter')
            ->assertSee('Unverified')
            ->assertDontSee('Pending Verification')
            ->assertSee('Showing 2 records from your assigned villages')
            ->assertSee('10 per page')
            ->assertDontSee('Add Vaccination Record');

        $this->actingAs($worker)
            ->get(route('role.vaccination-records.index', [
                'roleSlug' => 'health-worker',
                'search' => 'Aung',
                'vaccine_id' => $bcg->vaccine_id,
                'status' => 'verified',
                'per_page' => 25,
            ]))
            ->assertOk()
            ->assertSee('Aung Aung')
            ->assertSee('25 per page')
            ->assertDontSee('Su Su')
            ->assertDontSee('Outside Child');

        $response = $this->actingAs($worker)
            ->get(route('role.vaccination-records.export', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Verification Status', $csv);
        $this->assertStringContainsString('Aung Aung', $csv);
        $this->assertStringContainsString('Su Su', $csv);
        $this->assertStringContainsString('Unverified', $csv);
        $this->assertStringNotContainsString('Outside Child', $csv);
        $this->assertStringNotContainsString('History Only Child', $csv);
    }

    /**
     * @return array{User, Ward, Ward}
     */
    private function createWorkerWithWards(): array
    {
        $role = Role::create(['name' => 'Health Worker', 'guard_name' => 'web']);
        $worker = User::factory()->create(['email_verified_at' => now()]);
        $worker->assignRole($role);

        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $state = State::create([
            'country_id' => $country->id,
            'source_id' => 'vaccination-records-state',
            'name' => 'Vaccination Records State',
        ]);
        $district = District::create([
            'state_id' => $state->id,
            'source_id' => 'vaccination-records-district',
            'name' => 'Vaccination Records District',
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'source_id' => 'vaccination-records-township',
            'name' => 'Vaccination Records Township',
        ]);
        $assignedWard = $township->wards()->create([
            'source_id' => 'vaccination-records-assigned',
            'name' => 'Assigned Village',
        ]);
        $otherWard = $township->wards()->create([
            'source_id' => 'vaccination-records-other',
            'name' => 'Other Village',
        ]);

        HealthWorkerAssignment::create([
            'health_worker_id' => $worker->id,
            'ward_id' => $assignedWard->id,
            'assigned_at' => today()->toDateString(),
            'is_active' => true,
        ]);

        return [$worker, $assignedWard, $otherWard];
    }

    private function createRecord(User $worker, Ward $ward, Vaccine $vaccine, string $childName, bool $verified = false): void
    {
        $guardian = Guardian::create(['ward_id' => $ward->id]);
        $child = Child::create([
            'guardian_id' => $guardian->guardian_id,
            'full_name' => $childName,
            'date_of_birth' => today()->subYear()->toDateString(),
        ]);
        $batch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => 'BATCH-'.$child->child_id,
            'expiry_date' => today()->addYear()->toDateString(),
        ]);

        VaccinationRecord::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'batch_id' => $batch->batch_id,
            'administered_at' => now(),
            'administered_by_user_id' => $worker->id,
            'verified_by_user_id' => $verified ? $worker->id : null,
        ]);
    }

    private function createChild(Ward $ward, string $childName): Child
    {
        $guardian = Guardian::create(['ward_id' => $ward->id]);

        return Child::create([
            'guardian_id' => $guardian->guardian_id,
            'full_name' => $childName,
            'date_of_birth' => today()->subYear()->toDateString(),
        ]);
    }

    private function createStockBatch(Vaccine $vaccine, string $batchNumber, \DateTimeInterface $expiryDate, int $quantity): VaccineStockBatch
    {
        $batch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => $batchNumber,
            'received_date' => today()->toDateString(),
            'expiry_date' => $expiryDate,
        ]);
        VaccineStock::create([
            'batch_id' => $batch->batch_id,
            'quantity_on_hand' => $quantity,
        ]);

        return $batch;
    }
}
