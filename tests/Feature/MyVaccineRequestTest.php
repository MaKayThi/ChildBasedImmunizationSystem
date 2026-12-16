<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\District;
use App\Models\HealthWorkerAssignment;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Vaccine;
use App\Models\VaccineRequest;
use App\Models\VaccineRequestItem;
use App\Models\Ward;
use Database\Seeders\MasterDataCategorySeeder;
use Database\Seeders\MasterDataItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyVaccineRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_worker_sees_only_own_requests_and_can_filter_and_export_them(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();
        $otherWorker = User::factory()->create(['email_verified_at' => now()]);
        $otherWorker->assignRole($worker->roles()->first());
        HealthWorkerAssignment::create([
            'health_worker_id' => $otherWorker->id,
            'ward_id' => $assignedWard->id,
            'assigned_at' => today()->toDateString(),
            'is_active' => true,
        ]);
        $bcg = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $opv = Vaccine::create(['vaccine_name' => 'OPV', 'is_active' => true]);
        $mine = $this->createRequest($worker, $assignedWard, $bcg, 'pending');
        $otherMine = $this->createRequest($worker, $otherWard, $opv, 'received');
        $notMine = $this->createRequest($otherWorker, $assignedWard, $opv, 'pending');

        $this->actingAs($worker)
            ->get(route('role.my-vaccine-requests.index', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertSee('My Vaccine Requests')
            ->assertSee('Total Requests')
            ->assertSee('Processing Requests')
            ->assertSee('REQ-'.str_pad((string) $mine->request_id, 3, '0', STR_PAD_LEFT))
            ->assertSee('REQ-'.str_pad((string) $otherMine->request_id, 3, '0', STR_PAD_LEFT))
            ->assertDontSee('name="date_from"', false)
            ->assertDontSee('name="date_to"', false)
            ->assertDontSee('Reset')
            ->assertDontSee('REQ-'.str_pad((string) $notMine->request_id, 3, '0', STR_PAD_LEFT));

        $this->get(route('role.my-vaccine-requests.index', [
            'roleSlug' => 'health-worker',
            'search' => 'BCG',
            'status' => 'pending',
        ]))
            ->assertOk()
            ->assertSee('BCG')
            ->assertDontSee('OPV');

        $this->get(route('role.my-vaccine-requests.show', [
            'roleSlug' => 'health-worker',
            'vaccineRequest' => $notMine,
        ]))->assertNotFound();

        $response = $this->get(route('role.my-vaccine-requests.export', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('BCG', $csv);
        $this->assertStringContainsString('OPV', $csv);
        $this->assertStringNotContainsString('REQ-'.str_pad((string) $notMine->request_id, 3, '0', STR_PAD_LEFT), $csv);
    }

    public function test_health_worker_can_submit_a_request_for_an_assigned_village_with_multiple_vaccines(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();
        $bcg = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $opv = Vaccine::create(['vaccine_name' => 'OPV', 'is_active' => true]);

        $this->actingAs($worker)
            ->get(route('role.my-vaccine-requests.create', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertSee('New Vaccine Request')
            ->assertSee($assignedWard->name)
            ->assertDontSee($otherWard->name)
            ->assertSee('BCG')
            ->assertSee('OPV');

        $response = $this->post(route('role.my-vaccine-requests.store', ['roleSlug' => 'health-worker']), [
            'village_id' => $assignedWard->id,
            'needed_by_date' => today()->addWeek()->toDateString(),
            'vaccines' => [
                ['vaccine_id' => $bcg->vaccine_id, 'requested_quantity' => 30],
                ['vaccine_id' => $opv->vaccine_id, 'requested_quantity' => 50],
            ],
            'notes' => 'Routine outreach session',
        ]);

        $request = VaccineRequest::query()->where('requested_by_user_id', $worker->id)->firstOrFail();
        $response->assertRedirect(route('role.my-vaccine-requests.show', [
            'roleSlug' => 'health-worker',
            'vaccineRequest' => $request,
        ]))->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Vaccine request submitted successfully.');

        $this->get(route('role.my-vaccine-requests.show', [
            'roleSlug' => 'health-worker',
            'vaccineRequest' => $request,
        ]))
            ->assertOk()
            ->assertSee('Vaccine Request Details')
            ->assertSee('BCG')
            ->assertSee('50 doses requested');

        $this->assertDatabaseHas('vaccine_requests', [
            'request_id' => $request->request_id,
            'requested_by_user_id' => $worker->id,
            'village_id' => $assignedWard->id,
            'status_value_id' => $this->statusId('pending'),
            'notes' => 'Routine outreach session',
        ]);
        $this->assertDatabaseHas('vaccine_request_items', [
            'request_id' => $request->request_id,
            'vaccine_id' => $bcg->vaccine_id,
            'requested_quantity' => 30,
        ]);
        $this->assertDatabaseHas('vaccine_request_items', [
            'request_id' => $request->request_id,
            'vaccine_id' => $opv->vaccine_id,
            'requested_quantity' => 50,
        ]);
    }

    public function test_requesting_health_worker_can_confirm_receipt_of_a_shipped_request(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $request = $this->createRequest($worker, $assignedWard, $vaccine, 'shipped');

        $this->actingAs($worker)
            ->get(route('role.my-vaccine-requests.show', [
                'roleSlug' => 'health-worker',
                'vaccineRequest' => $request,
            ]))
            ->assertOk()
            ->assertSee('Confirm Receipt');

        $this->post(route('role.my-vaccine-requests.receive', [
            'roleSlug' => 'health-worker',
            'vaccineRequest' => $request,
        ]))
            ->assertRedirect(route('role.my-vaccine-requests.show', [
                'roleSlug' => 'health-worker',
                'vaccineRequest' => $request,
            ]))
            ->assertSessionHas('success', 'Vaccine request receipt confirmed.');

        $this->assertDatabaseHas('vaccine_requests', [
            'request_id' => $request->request_id,
            'status_value_id' => $this->statusId('received'),
        ]);

        $this->get(route('role.my-vaccine-requests.show', [
            'roleSlug' => 'health-worker',
            'vaccineRequest' => $request,
        ]))
            ->assertOk()
            ->assertSee('Received')
            ->assertDontSee('Confirm Receipt');
    }

    public function test_receipt_confirmation_rejects_unshipped_and_other_workers_requests(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $pendingRequest = $this->createRequest(
            $worker,
            $assignedWard,
            $vaccine,
            'pending'
        );
        $otherWorker = User::factory()->create(['email_verified_at' => now()]);
        $otherWorker->assignRole($worker->roles()->first());
        $otherWorkersRequest = $this->createRequest(
            $otherWorker,
            $assignedWard,
            $vaccine,
            'shipped'
        );

        $this->actingAs($worker)
            ->from(route('role.my-vaccine-requests.show', [
                'roleSlug' => 'health-worker',
                'vaccineRequest' => $pendingRequest,
            ]))
            ->post(route('role.my-vaccine-requests.receive', [
                'roleSlug' => 'health-worker',
                'vaccineRequest' => $pendingRequest,
            ]))
            ->assertRedirect()
            ->assertSessionHasErrors('request');

        $this->post(route('role.my-vaccine-requests.receive', [
            'roleSlug' => 'health-worker',
            'vaccineRequest' => $otherWorkersRequest,
        ]))->assertNotFound();

        $this->assertDatabaseHas('vaccine_requests', [
            'request_id' => $pendingRequest->request_id,
            'status_value_id' => $this->statusId('pending'),
        ]);
        $this->assertDatabaseHas('vaccine_requests', [
            'request_id' => $otherWorkersRequest->request_id,
            'status_value_id' => $this->statusId('shipped'),
        ]);
    }

    public function test_health_worker_cannot_submit_for_unassigned_village_or_duplicate_vaccine_items(): void
    {
        $this->seedStatuses();
        [$worker, , $otherWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $payload = [
            'village_id' => $otherWard->id,
            'needed_by_date' => today()->addWeek()->toDateString(),
            'vaccines' => [
                ['vaccine_id' => $vaccine->vaccine_id, 'requested_quantity' => 10],
            ],
        ];

        $this->actingAs($worker)
            ->from(route('role.my-vaccine-requests.create', ['roleSlug' => 'health-worker']))
            ->post(route('role.my-vaccine-requests.store', ['roleSlug' => 'health-worker']), $payload)
            ->assertRedirect(route('role.my-vaccine-requests.create', ['roleSlug' => 'health-worker']))
            ->assertSessionHasErrors('village_id');

        $payload['village_id'] = $worker->activeHealthWorkerAssignments()->value('ward_id');
        $payload['vaccines'][] = ['vaccine_id' => $vaccine->vaccine_id, 'requested_quantity' => 5];

        $this->post(route('role.my-vaccine-requests.store', ['roleSlug' => 'health-worker']), $payload)
            ->assertSessionHasErrors('vaccines.1.vaccine_id');

        $this->assertDatabaseCount('vaccine_requests', 0);
    }

    /**
     * @return array{User, Ward, Ward}
     */
    private function createWorkerWithWards(string $suffix = 'worker'): array
    {
        $role = Role::query()->firstOrCreate(['name' => 'Health Worker', 'guard_name' => 'web']);
        $worker = User::factory()->create(['email_verified_at' => now()]);
        $worker->assignRole($role);

        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar '.$suffix,
        ]);
        $state = State::create([
            'country_id' => $country->id,
            'source_id' => 'my-vaccine-request-state-'.$suffix,
            'name' => 'Vaccine Request State '.$suffix,
        ]);
        $district = District::create([
            'state_id' => $state->id,
            'source_id' => 'my-vaccine-request-district-'.$suffix,
            'name' => 'Vaccine Request District '.$suffix,
        ]);
        $township = Township::create([
            'district_id' => $district->id,
            'source_id' => 'my-vaccine-request-township-'.$suffix,
            'name' => 'Vaccine Request Township '.$suffix,
        ]);
        $assignedWard = $township->wards()->create([
            'source_id' => 'my-vaccine-request-assigned-'.$suffix,
            'name' => 'Assigned Village '.$suffix,
        ]);
        $otherWard = $township->wards()->create([
            'source_id' => 'my-vaccine-request-other-'.$suffix,
            'name' => 'Other Village '.$suffix,
        ]);

        HealthWorkerAssignment::create([
            'health_worker_id' => $worker->id,
            'ward_id' => $assignedWard->id,
            'assigned_at' => today()->toDateString(),
            'is_active' => true,
        ]);

        return [$worker, $assignedWard, $otherWard];
    }

    private function createRequest(User $requester, Ward $ward, Vaccine $vaccine, string $statusKey): VaccineRequest
    {
        $request = VaccineRequest::create([
            'village_id' => $ward->id,
            'requested_by_user_id' => $requester->id,
            'needed_by_date' => today()->addWeek(),
            'status_value_id' => $this->statusId($statusKey),
        ]);
        VaccineRequestItem::create([
            'request_id' => $request->request_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'requested_quantity' => 25,
        ]);

        return $request;
    }

    private function seedStatuses(): void
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);
    }

    private function statusId(string $key): int
    {
        $category = MasterDataCategory::query()->where('key', 'status')->firstOrFail();

        $status = MasterDataItem::query()
            ->where('master_data_category_id', $category->id)
            ->where('key', $key)
            ->firstOrFail();

        return (int) $status->getKey();
    }
}
