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
use App\Models\VaccinationRecord;
use App\Models\VaccinationSchedule;
use App\Models\VaccinationSession;
use App\Models\Vaccine;
use App\Models\Ward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthWorkerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_worker_dashboard_shows_only_data_from_active_assignments(): void
    {
        $role = Role::create(['name' => 'Health Worker', 'guard_name' => 'web']);
        $worker = User::factory()->create([
            'first_name' => 'Aye',
            'last_name' => 'Worker',
            'email_verified_at' => now(),
        ]);
        $worker->assignRole($role);

        [$assignedWard, $otherWard] = $this->createWards();

        HealthWorkerAssignment::create([
            'health_worker_id' => $worker->id,
            'ward_id' => $assignedWard->id,
            'assigned_at' => today()->toDateString(),
            'is_active' => true,
        ]);

        $vaccine = Vaccine::create(['vaccine_name' => 'Test Vaccine', 'is_active' => true]);
        $assignedChild = $this->createChild('Assigned Child', $assignedWard);
        $otherChild = $this->createChild('Outside Child', $otherWard);

        $this->createSchedule($assignedChild, $vaccine, today()->addDays(7), 1);
        $this->createSchedule($assignedChild, $vaccine, today()->subDays(3), 2);
        $this->createSchedule($otherChild, $vaccine, today()->addDays(2), 1);
        VaccinationRecord::create([
            'child_id' => $assignedChild->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'administered_at' => now(),
            'administered_by_user_id' => $worker->id,
        ]);

        VaccinationSession::create([
            'created_by_user_id' => $worker->id,
            'session_name' => 'Assigned session',
            'session_date' => today()->addDays(10)->toDateString(),
            'village_id' => $assignedWard->id,
        ]);
        VaccinationSession::create([
            'created_by_user_id' => $worker->id,
            'session_name' => 'Outside session',
            'session_date' => today()->addDays(10)->toDateString(),
            'village_id' => $otherWard->id,
        ]);

        $this->actingAs($worker)
            ->get('/health-worker/dashboard')
            ->assertOk()
            ->assertSee('Health Worker Dashboard')
            ->assertSee('Welcome back, Aye Worker!')
            ->assertSee('My Villages Overview')
            ->assertSee('Children with doses due')
            ->assertSee('Last recorded dose')
            ->assertSee('View Village Coverage Summary')
            ->assertSee('role="progressbar"', false)
            ->assertSee('sidebar-link-active', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Village up-to-date vaccination chart', false)
            ->assertSee('assigned village', false)
            ->assertSee('Child Management')
            ->assertDontSee('Immunization Monitoring')
            ->assertSee('Vaccination Records')
            ->assertSee('Vaccine Request')
            ->assertSee('Vaccination Sessions')
            ->assertSee('aria-label="0 percent up-to-date vaccination coverage"', false)
            ->assertSee('stroke-dasharray="263.89"', false)
            ->assertSee('stroke-dashoffset="263.89"', false)
            ->assertSee('data-chart-series="coverage"', false)
            ->assertSee('data-value="0"', false)
            ->assertSee('y="0"', false)
            ->assertSee('height="144"', false)
            ->assertSee('data-chart-series="due"', false)
            ->assertSee('data-value="1"', false)
            ->assertDontSee('Logout')
            ->assertSee('data-metric="total-children" data-value="1"', false)
            ->assertSee('data-metric="due-for-vaccination" data-value="1"', false)
            ->assertSee('data-metric="overdue-cases" data-value="1"', false)
            ->assertSee('Up to date: 0 of 1 children with doses due')
            ->assertSee('Children with any recorded dose: 1 of 1 registered (100%).')
            ->assertSee('Assigned Village')
            ->assertDontSee('Other Village')
            ->assertSee('Assigned Child')
            ->assertDontSee('Outside Child')
            ->assertSee('Assigned session')
            ->assertDontSee('Outside session')
            ->assertDontSee('Administrative activity');
    }

    /**
     * @return array{Ward, Ward}
     */
    private function createWards(): array
    {
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $state = State::create([
            'country_id' => $country->id,
            'source_id' => 'dashboard-test-state',
            'name' => 'Dashboard Test State',
        ]);
        $district = District::create([
            'state_id' => $state->id,
            'source_id' => 'dashboard-test-district',
            'name' => 'Dashboard Test District',
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'source_id' => 'dashboard-test-township',
            'name' => 'Dashboard Test Township',
        ]);

        return [
            $township->wards()->create([
                'source_id' => 'dashboard-assigned-village',
                'name' => 'Assigned Village',
            ]),
            $township->wards()->create([
                'source_id' => 'dashboard-other-village',
                'name' => 'Other Village',
            ]),
        ];
    }

    private function createChild(string $name, Ward $ward): Child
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

    private function createSchedule(Child $child, Vaccine $vaccine, $dueDate, int $doseNumber): void
    {
        VaccinationSchedule::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'dose_number' => $doseNumber,
            'due_date' => $dueDate->toDateString(),
        ]);
    }
}
