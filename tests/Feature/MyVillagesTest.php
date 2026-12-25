<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Country;
use App\Models\District;
use App\Models\Guardian;
use App\Models\HealthWorkerAssignment;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\VaccinationSchedule;
use App\Models\VaccinationSession;
use App\Models\Vaccine;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyVillagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_my_villages_is_scoped_to_the_workers_active_assignments(): void
    {
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();

        $vaccine = Vaccine::create(['vaccine_name' => 'Test Vaccine', 'is_active' => true]);
        $this->createChild($assignedWard);
        $outsideChild = $this->createChild($otherWard);
        VaccinationSchedule::create([
            'child_id' => $outsideChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'due_date' => today()->addDays(7)->toDateString(),
        ]);
        $assignedChild = $this->createChild($assignedWard);
        VaccinationSchedule::create([
            'child_id' => $assignedChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 1,
            'due_date' => today()->addDays(7)->toDateString(),
        ]);
        VaccinationSchedule::create([
            'child_id' => $assignedChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => 2,
            'due_date' => today()->subDays(3)->toDateString(),
        ]);

        VaccinationSession::create([
            'created_by_user_id' => $worker->id,
            'session_name' => 'Assigned outreach',
            'session_date' => today()->addDays(10)->toDateString(),
            'village_id' => $assignedWard->id,
        ]);
        VaccinationSession::create([
            'created_by_user_id' => $worker->id,
            'session_name' => 'Outside outreach',
            'session_date' => today()->addDays(10)->toDateString(),
            'village_id' => $otherWard->id,
        ]);

        $this->actingAs($worker)
            ->get('/health-worker/my-villages')
            ->assertOk()
            ->assertSee('My Villages')
            ->assertSee('Assigned Village')
            ->assertSee('Up-to-date')
            ->assertSee('0 / 1 with doses due')
            ->assertDontSee('Other Village')
            ->assertSee('data-metric="assigned-villages" data-value="1"', false)
            ->assertSee('data-metric="total-children" data-value="2"', false)
            ->assertSee('data-metric="children-due" data-value="1"', false)
            ->assertSee('data-metric="upcoming-sessions" data-value="1"', false)
            ->assertSee('Next Session')
            ->assertSee('Assigned outreach')
            ->assertDontSee('Outside outreach');
    }

    public function test_village_details_and_export_cannot_access_unassigned_villages(): void
    {
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();
        $this->createChild($assignedWard, 'Assigned Address Child');
        $this->createChild($otherWard, 'Outside Village Child');
        $directGuardian = Guardian::create([
            'user_id' => User::factory()->create()->id,
            'ward_id' => $assignedWard->id,
            'full_name' => 'Direct Ward Guardian',
        ]);
        Child::create([
            'guardian_id' => $directGuardian->guardian_id,
            'full_name' => 'Assigned Ward Child',
            'date_of_birth' => today()->subYears(2)->toDateString(),
        ]);

        $this->actingAs($worker)
            ->get(route('role.my-villages.show', ['roleSlug' => 'health-worker', 'ward' => $assignedWard->id]))
            ->assertOk()
            ->assertSee('Assigned Village')
            ->assertSee('Children in this village')
            ->assertSee('Assigned Address Child')
            ->assertSee('Assigned Ward Child')
            ->assertDontSee('Outside Village Child')
            ->assertSee('Assignment details');

        $this->actingAs($worker)
            ->get(route('role.my-villages.show', ['roleSlug' => 'health-worker', 'ward' => $otherWard->id]))
            ->assertNotFound();

        $response = $this->actingAs($worker)
            ->get(route('role.my-villages.export', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Assigned Village', $csv);
        $this->assertStringNotContainsString('Other Village', $csv);
    }

    /**
     * @return array{User, Ward, Ward}
     */
    private function createWorkerWithWards(): array
    {
        $role = Role::create(['name' => 'Health Worker', 'guard_name' => 'web']);
        $worker = User::factory()->create(['email_verified_at' => now()]);
        $worker->assignRole($role);

        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $state = State::create([
            'country_id' => $country->id,
            'source_id' => 'my-villages-test-state',
            'name' => 'My Villages Test State',
        ]);
        $district = District::create([
            'state_id' => $state->id,
            'source_id' => 'my-villages-test-district',
            'name' => 'My Villages Test District',
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'source_id' => 'my-villages-test-township',
            'name' => 'My Villages Test Township',
        ]);
        $assignedWard = $township->wards()->create([
            'source_id' => 'my-villages-assigned',
            'name' => 'Assigned Village',
        ]);
        $otherWard = $township->wards()->create([
            'source_id' => 'my-villages-other',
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

    private function createChild(Ward $ward, string $name = 'Test Child'): Child
    {
        $guardianUser = User::factory()->create();
        $guardian = Guardian::create(['user_id' => $guardianUser->id]);
        UserAddress::create([
            'user_id' => $guardianUser->id,
            'ward_id' => $ward->id,
            'assigned_at' => today()->toDateString(),
            'is_active' => true,
        ]);

        return Child::create([
            'guardian_id' => $guardian->guardian_id,
            'full_name' => $name,
            'date_of_birth' => today()->subYear()->toDateString(),
        ]);
    }
}
