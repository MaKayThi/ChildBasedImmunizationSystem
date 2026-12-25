<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\District;
use App\Models\Child;
use App\Models\Guardian;
use App\Models\HealthWorkerAssignment;
use App\Models\ImmunizationGuideline;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\SessionChild;
use App\Models\SessionVaccine;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Vaccine;
use App\Models\VaccineRequest;
use App\Models\VaccineRequestItem;
use App\Models\VaccineStock;
use App\Models\VaccineStockBatch;
use App\Models\VaccineStockTransaction;
use App\Models\VaccinationSchedule;
use App\Models\VaccinationSession;
use App\Models\VillageVaccineStock;
use App\Models\Ward;
use App\Services\VaccineRequestService;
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

    public function test_health_worker_request_uses_only_session_participants_outstanding_schedules_and_usable_stock(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();
        $bcg = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $opv = Vaccine::create(['vaccine_name' => 'OPV', 'is_active' => true]);
        $session = $this->createRequestSession($worker, $assignedWard, [$bcg, $opv]);
        $participantOne = $this->createChild($assignedWard, 'Participant One');
        $participantTwo = $this->createChild($assignedWard, 'Participant Two');
        $outsideChild = $this->createChild($assignedWard, 'Not In Session');
        SessionChild::create([
            'session_id' => $session->session_id,
            'child_id' => $participantOne->child_id,
        ]);
        SessionChild::create([
            'session_id' => $session->session_id,
            'child_id' => $participantTwo->child_id,
        ]);

        $bcgGuideline = $this->createGuideline($bcg);
        $opvGuideline = $this->createGuideline($opv);
        foreach ([$participantOne, $participantTwo, $outsideChild] as $child) {
            VaccinationSchedule::create([
                'child_id' => $child->child_id,
                'vaccine_id' => $bcg->vaccine_id,
                'guideline_id' => $bcgGuideline->guideline_id,
                'dose_number' => 1,
                'due_date' => today()->toDateString(),
            ]);
        }
        VaccinationSchedule::create([
            'child_id' => $participantOne->child_id,
            'vaccine_id' => $opv->vaccine_id,
            'guideline_id' => $opvGuideline->guideline_id,
            'dose_number' => 1,
            'due_date' => today()->toDateString(),
        ]);
        $completedSchedule = VaccinationSchedule::create([
            'child_id' => $participantTwo->child_id,
            'vaccine_id' => $opv->vaccine_id,
            'guideline_id' => $opvGuideline->guideline_id,
            'dose_number' => 1,
            'due_date' => today()->toDateString(),
            'status_value_id' => $this->statusId('completed'),
            'completed_at' => now(),
        ]);

        $activeBatch = VaccineStockBatch::create([
            'vaccine_id' => $bcg->vaccine_id,
            'batch_number' => 'REQUEST-USABLE-BCG',
            'received_date' => today()->toDateString(),
            'expiry_date' => today()->addYear()->toDateString(),
            'stock_status_value_id' => $this->statusId('active'),
        ]);
        $expiredBatch = VaccineStockBatch::create([
            'vaccine_id' => $bcg->vaccine_id,
            'batch_number' => 'REQUEST-EXPIRED-BCG',
            'received_date' => today()->subYear()->toDateString(),
            'expiry_date' => today()->subDay()->toDateString(),
        ]);
        $inactiveBatch = VaccineStockBatch::create([
            'vaccine_id' => $bcg->vaccine_id,
            'batch_number' => 'REQUEST-INACTIVE-BCG',
            'received_date' => today()->toDateString(),
            'expiry_date' => today()->addYear()->toDateString(),
            'stock_status_value_id' => $this->statusId('inactive'),
        ]);
        $opvBatch = VaccineStockBatch::create([
            'vaccine_id' => $opv->vaccine_id,
            'batch_number' => 'REQUEST-USABLE-OPV',
            'received_date' => today()->toDateString(),
            'expiry_date' => today()->addYear()->toDateString(),
            'stock_status_value_id' => $this->statusId('active'),
        ]);
        $bcgStock = VillageVaccineStock::create([
            'village_id' => $assignedWard->id,
            'batch_id' => $activeBatch->batch_id,
            'quantity_on_hand' => 1,
        ]);
        VillageVaccineStock::create([
            'village_id' => $assignedWard->id,
            'batch_id' => $expiredBatch->batch_id,
            'quantity_on_hand' => 8,
        ]);
        VillageVaccineStock::create([
            'village_id' => $assignedWard->id,
            'batch_id' => $inactiveBatch->batch_id,
            'quantity_on_hand' => 5,
        ]);
        $opvStock = VillageVaccineStock::create([
            'village_id' => $assignedWard->id,
            'batch_id' => $opvBatch->batch_id,
            'quantity_on_hand' => 2,
        ]);

        $this->actingAs($worker)
            ->get(route('role.my-vaccine-requests.create', [
                'roleSlug' => 'health-worker',
                'session_id' => $session->session_id,
            ]))
            ->assertOk()
            ->assertSee('Create Vaccine Request')
            ->assertSee($session->session_name)
            ->assertSee($assignedWard->name)
            ->assertSee('Target Children Count')
            ->assertSee('Children Requiring This Vaccine')
            ->assertSee('>2</dd>', false)
            ->assertSee('Available Village Stock');

        $response = $this->post(route('role.my-vaccine-requests.store', ['roleSlug' => 'health-worker']), [
            'session_id' => $session->session_id,
            'notes' => 'Session-based request',
            'village_id' => 99999,
            'vaccines' => [
                ['vaccine_id' => $opv->vaccine_id, 'requested_quantity' => 999],
            ],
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
            ->assertSee($session->session_name)
            ->assertSee('1 doses requested');

        $this->assertDatabaseHas('vaccine_requests', [
            'request_id' => $request->request_id,
            'requested_by_user_id' => $worker->id,
            'village_id' => $assignedWard->id,
            'session_id' => $session->session_id,
            'target_children_count' => 2,
            'status_value_id' => $this->statusId('pending'),
            'notes' => 'Session-based request',
        ]);
        $this->assertSame(
            $session->session_date->toDateString(),
            $request->fresh()->needed_by_date->toDateString()
        );
        $this->assertDatabaseHas('vaccine_request_items', [
            'request_id' => $request->request_id,
            'vaccine_id' => $bcg->vaccine_id,
            'children_requiring_count' => 2,
            'required_doses' => 2,
            'available_stock' => 1,
            'requested_quantity' => 1,
        ]);
        $this->assertDatabaseHas('vaccine_request_items', [
            'request_id' => $request->request_id,
            'vaccine_id' => $opv->vaccine_id,
            'children_requiring_count' => 1,
            'required_doses' => 1,
            'available_stock' => 2,
            'requested_quantity' => 0,
        ]);
        $this->assertNotNull($completedSchedule->fresh()->completed_at);
        $this->assertSame(1, (int) $bcgStock->fresh()->quantity_on_hand);
        $this->assertSame(2, (int) $opvStock->fresh()->quantity_on_hand);
        $this->assertSame(1, VaccineRequest::query()->where('session_id', $session->session_id)->count());

        $this->get(route('role.my-vaccine-requests.create', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertDontSee('value="'.$session->session_id.'"', false);
        $this->post(route('role.my-vaccine-requests.store', ['roleSlug' => 'health-worker']), [
            'session_id' => $session->session_id,
        ])->assertSessionHasErrors('session_id');
    }

    public function test_health_worker_cannot_request_another_workers_or_completed_sessions(): void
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
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $otherWorkersSession = $this->createRequestSession($otherWorker, $assignedWard, [$vaccine]);
        $completedSession = $this->createRequestSession($worker, $assignedWard, [$vaccine], 'Completed Session');
        $unassignedSession = $this->createRequestSession($worker, $otherWard, [$vaccine], 'Unassigned Session');
        $completedSession->status_value_id = $this->statusId('completed');
        $completedSession->save();

        $this->actingAs($worker)
            ->get(route('role.my-vaccine-requests.create', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertDontSee($otherWorkersSession->session_name)
            ->assertDontSee($completedSession->session_name)
            ->assertDontSee($unassignedSession->session_name);

        $this->post(route('role.my-vaccine-requests.store', ['roleSlug' => 'health-worker']), [
            'session_id' => $otherWorkersSession->session_id,
        ])->assertSessionHasErrors('session_id');

        $this->post(route('role.my-vaccine-requests.store', ['roleSlug' => 'health-worker']), [
            'session_id' => $completedSession->session_id,
        ])->assertSessionHasErrors('session_id');

        $this->post(route('role.my-vaccine-requests.store', ['roleSlug' => 'health-worker']), [
            'session_id' => $unassignedSession->session_id,
        ])->assertSessionHasErrors('session_id');
    }

    public function test_health_worker_can_see_the_admin_rejection_reason(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $request = $this->createRequest($worker, $assignedWard, $vaccine, 'pending');
        $rejectionReason = 'Insufficient stock for the requested quantities.';
        $admin = User::factory()->create();

        $this->actingAs($admin);
        app(VaccineRequestService::class)->rejectRequest(
            $request->request_id,
            $rejectionReason
        );

        $this->actingAs($worker)
            ->get(route('role.my-vaccine-requests.show', [
                'roleSlug' => 'health-worker',
                'vaccineRequest' => $request->request_id,
            ]))
            ->assertOk()
            ->assertSee('Rejection Reason')
            ->assertSee($rejectionReason);
    }

    public function test_request_form_uses_stock_from_the_selected_session_village_only(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $session = $this->createRequestSession($worker, $assignedWard, [$vaccine]);
        $child = $this->createChild($assignedWard, 'Stock Test Child');
        SessionChild::create([
            'session_id' => $session->session_id,
            'child_id' => $child->child_id,
        ]);
        $guideline = $this->createGuideline($vaccine);
        VaccinationSchedule::create([
            'child_id' => $child->child_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_id' => $guideline->guideline_id,
            'dose_number' => 1,
            'due_date' => today()->toDateString(),
        ]);
        $assignedBatch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => 'ASSIGNED-STOCK',
            'received_date' => today()->toDateString(),
            'expiry_date' => today()->addYear()->toDateString(),
        ]);
        $otherBatch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => 'OTHER-STOCK',
            'received_date' => today()->toDateString(),
            'expiry_date' => today()->addYear()->toDateString(),
        ]);
        VillageVaccineStock::create([
            'village_id' => $assignedWard->id,
            'batch_id' => $assignedBatch->batch_id,
            'quantity_on_hand' => 17,
        ]);
        VillageVaccineStock::create([
            'village_id' => $otherWard->id,
            'batch_id' => $otherBatch->batch_id,
            'quantity_on_hand' => 99,
        ]);

        $this->actingAs($worker)
            ->get(route('role.my-vaccine-requests.create', [
                'roleSlug' => 'health-worker',
                'session_id' => $session->session_id,
            ]))
            ->assertOk()
            ->assertSee('Request Summary')
            ->assertSee('Available Village Stock')
            ->assertSee('>17</dd>', false)
            ->assertDontSee('99');
    }

    public function test_requesting_health_worker_can_confirm_receipt_of_a_shipped_request(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $request = $this->createRequest($worker, $assignedWard, $vaccine, 'shipped');
        $item = $request->items()->firstOrFail();
        $item->approved_quantity = 25;
        $item->save();
        $batch = $this->createDispatchBatch($request, $item, $vaccine, $worker, 25);

        $this->actingAs($worker)
            ->get(route('role.my-vaccine-requests.show', [
                'roleSlug' => 'health-worker',
                'vaccineRequest' => $request,
            ]))
            ->assertOk()
            ->assertSee('Confirm Actual Receipt')
            ->assertSee('Actually received');

        $this->post(route('role.my-vaccine-requests.receive', [
            'roleSlug' => 'health-worker',
            'vaccineRequest' => $request,
        ]), [
            'received_quantities' => [$item->request_item_id => 20],
        ])
            ->assertRedirect(route('role.my-vaccine-requests.show', [
                'roleSlug' => 'health-worker',
                'vaccineRequest' => $request,
            ]))
            ->assertSessionHas('success', 'Vaccine request receipt confirmed.');

        $this->assertDatabaseHas('vaccine_requests', [
            'request_id' => $request->request_id,
            'status_value_id' => $this->statusId('received'),
        ]);
        $this->assertDatabaseHas('village_vaccine_stock', [
            'village_id' => $assignedWard->id,
            'batch_id' => $batch->batch_id,
            'quantity_on_hand' => 20,
        ]);
        $this->assertDatabaseHas('vaccine_stock_transactions', [
            'batch_id' => $batch->batch_id,
            'village_id' => $assignedWard->id,
            'quantity_change' => 20,
            'reference_type' => 'vaccine_request_receipt',
        ]);
        $this->assertDatabaseHas('vaccine_request_items', [
            'request_item_id' => $item->request_item_id,
            'received_quantity' => 20,
        ]);

        $this->get(route('role.my-vaccine-requests.show', [
            'roleSlug' => 'health-worker',
            'vaccineRequest' => $request,
        ]))
            ->assertOk()
            ->assertSee('Received')
            ->assertSee('20 actually received')
            ->assertDontSee('Confirm Actual Receipt');

        $this->from(route('role.my-vaccine-requests.show', [
            'roleSlug' => 'health-worker',
            'vaccineRequest' => $request,
        ]))->post(route('role.my-vaccine-requests.receive', [
            'roleSlug' => 'health-worker',
            'vaccineRequest' => $request,
        ]), [
            'received_quantities' => [$item->request_item_id => 20],
        ])->assertSessionHasErrors('request');

        $this->assertDatabaseHas('village_vaccine_stock', [
            'village_id' => $assignedWard->id,
            'batch_id' => $batch->batch_id,
            'quantity_on_hand' => 20,
        ]);
        $this->assertDatabaseCount('vaccine_stock_transactions', 2);
    }

    public function test_approved_request_does_not_add_village_stock_and_each_vaccine_receives_its_own_balance(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard] = $this->createWorkerWithWards();
        $bcg = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $opv = Vaccine::create(['vaccine_name' => 'OPV', 'is_active' => true]);
        $request = $this->createRequest($worker, $assignedWard, $bcg, 'pending');
        $bcgItem = $request->items()->firstOrFail();
        $opvItem = VaccineRequestItem::create([
            'request_id' => $request->request_id,
            'vaccine_id' => $opv->vaccine_id,
            'requested_quantity' => 15,
        ]);
        $bcgBatch = $this->createCentralBatch($bcg, $bcgItem, 25);
        $opvBatch = $this->createCentralBatch($opv, $opvItem, 15);

        $this->actingAs($worker);
        app(VaccineRequestService::class)->approveRequest(
            (int) $request->request_id,
            [
                $bcgItem->request_item_id => 25,
                $opvItem->request_item_id => 15,
            ]
        );

        $this->assertDatabaseCount('village_vaccine_stock', 0);
        $this->assertDatabaseHas('vaccine_stock', [
            'batch_id' => $bcgBatch->batch_id,
            'quantity_on_hand' => 25,
        ]);
        app(VaccineRequestService::class)->dispatchRequest(
            (int) $request->request_id,
            (int) $worker->id
        );
        $this->assertDatabaseHas('vaccine_stock_transactions', [
            'batch_id' => $bcgBatch->batch_id,
            'village_id' => null,
            'quantity_change' => -25,
        ]);
        $this->assertDatabaseHas('vaccine_stock_transactions', [
            'batch_id' => $opvBatch->batch_id,
            'village_id' => null,
            'quantity_change' => -15,
        ]);

        $this->post(route('role.my-vaccine-requests.receive', [
            'roleSlug' => 'health-worker',
            'vaccineRequest' => $request,
        ]), [
            'received_quantities' => [
                $bcgItem->request_item_id => 8,
                $opvItem->request_item_id => 12,
            ],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('village_vaccine_stock', [
            'village_id' => $assignedWard->id,
            'batch_id' => $bcgBatch->batch_id,
            'quantity_on_hand' => 8,
        ]);
        $this->assertDatabaseHas('village_vaccine_stock', [
            'village_id' => $assignedWard->id,
            'batch_id' => $opvBatch->batch_id,
            'quantity_on_hand' => 12,
        ]);
    }

    public function test_my_vaccine_stock_is_scoped_to_assigned_villages_and_filterable(): void
    {
        $this->seedStatuses();
        [$worker, $assignedWard, $otherWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'Assigned Vaccine', 'is_active' => true]);
        $otherVaccine = Vaccine::create(['vaccine_name' => 'Other Vaccine', 'is_active' => true]);
        $request = $this->createRequest($worker, $assignedWard, $vaccine, 'shipped');
        $item = $request->items()->firstOrFail();
        $item->approved_quantity = 25;
        $item->save();
        $assignedBatch = $this->createDispatchBatch($request, $item, $vaccine, $worker, 25);

        $otherRequest = $this->createRequest($worker, $otherWard, $otherVaccine, 'shipped');
        $otherItem = $otherRequest->items()->firstOrFail();
        $otherItem->approved_quantity = 25;
        $otherItem->save();
        $otherBatch = $this->createDispatchBatch($otherRequest, $otherItem, $otherVaccine, $worker, 25);
        $otherStock = VillageVaccineStock::create([
            'village_id' => $otherWard->id,
            'batch_id' => $otherBatch->batch_id,
            'quantity_on_hand' => 15,
        ]);

        $this->actingAs($worker)->post(route('role.my-vaccine-requests.receive', [
            'roleSlug' => 'health-worker',
            'vaccineRequest' => $request,
        ]), [
            'received_quantities' => [$item->request_item_id => 20],
        ])->assertSessionHasNoErrors();

        $this->get(route('role.my-vaccine-stock.index', ['roleSlug' => 'health-worker']))
            ->assertOk()
            ->assertSee('My Vaccine Stock')
            ->assertSee($assignedWard->name)
            ->assertSee('Assigned Vaccine')
            ->assertSee('Stock Transaction History')
            ->assertSee('Receipt')
            ->assertSee('+20')
            ->assertSee('Low stock')
            ->assertSee('20')
            ->assertDontSee($otherWard->name)
            ->assertDontSee('Other Vaccine');

        $this->get(route('role.my-vaccine-stock.index', [
            'roleSlug' => 'health-worker',
            'village_id' => $otherWard->id,
        ]))->assertSessionHasErrors('village_id');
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
        $pendingItem = $pendingRequest->items()->firstOrFail();
        $otherWorker = User::factory()->create(['email_verified_at' => now()]);
        $otherWorker->assignRole($worker->roles()->first());
        $otherWorkersRequest = $this->createRequest(
            $otherWorker,
            $assignedWard,
            $vaccine,
            'shipped'
        );
        $otherWorkersItem = $otherWorkersRequest->items()->firstOrFail();

        $this->actingAs($worker)
            ->from(route('role.my-vaccine-requests.show', [
                'roleSlug' => 'health-worker',
                'vaccineRequest' => $pendingRequest,
            ]))
            ->post(route('role.my-vaccine-requests.receive', [
                'roleSlug' => 'health-worker',
                'vaccineRequest' => $pendingRequest,
            ]), [
                'received_quantities' => [$pendingItem->request_item_id => 0],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('request');

        $this->post(route('role.my-vaccine-requests.receive', [
            'roleSlug' => 'health-worker',
            'vaccineRequest' => $otherWorkersRequest,
        ]), [
            'received_quantities' => [$otherWorkersItem->request_item_id => 0],
        ])->assertNotFound();

        $this->assertDatabaseHas('vaccine_requests', [
            'request_id' => $pendingRequest->request_id,
            'status_value_id' => $this->statusId('pending'),
        ]);
        $this->assertDatabaseHas('vaccine_requests', [
            'request_id' => $otherWorkersRequest->request_id,
            'status_value_id' => $this->statusId('shipped'),
        ]);
    }

    public function test_health_worker_cannot_submit_a_village_based_request_without_a_session(): void
    {
        $this->seedStatuses();
        [$worker, , $otherWard] = $this->createWorkerWithWards();
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);

        $this->actingAs($worker)
            ->from(route('role.my-vaccine-requests.create', ['roleSlug' => 'health-worker']))
            ->post(route('role.my-vaccine-requests.store', ['roleSlug' => 'health-worker']), [
                'village_id' => $otherWard->id,
                'vaccines' => [
                    ['vaccine_id' => $vaccine->vaccine_id, 'requested_quantity' => 10],
                ],
            ])
            ->assertRedirect(route('role.my-vaccine-requests.create', ['roleSlug' => 'health-worker']))
            ->assertSessionHasErrors('session_id');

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

    private function createRequestSession(
        User $creator,
        Ward $ward,
        array $vaccines,
        string $name = 'Request Session'
    ): VaccinationSession {
        $session = VaccinationSession::create([
            'created_by_user_id' => $creator->id,
            'session_name' => $name,
            'session_date' => today()->addWeek()->toDateString(),
            'village_id' => $ward->id,
            'location' => 'Test Clinic',
            'start_time' => '09:00',
            'status_value_id' => $this->statusId('planned'),
            'session_type' => 'catch_up',
            'created_at' => now(),
        ]);

        foreach ($vaccines as $vaccine) {
            SessionVaccine::create([
                'session_id' => $session->session_id,
                'vaccine_id' => $vaccine->vaccine_id,
                'planned_quantity' => 10,
            ]);
        }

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

    private function createGuideline(Vaccine $vaccine): ImmunizationGuideline
    {
        return ImmunizationGuideline::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'guideline_name' => $vaccine->vaccine_name.' Dose 1',
            'version' => 'request-test',
            'dose_number' => 1,
            'recommended_age_days' => 0,
            'minimum_age_days' => 0,
            'is_active' => true,
        ]);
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

    private function createDispatchBatch(
        VaccineRequest $request,
        VaccineRequestItem $item,
        Vaccine $vaccine,
        User $worker,
        int $quantity
    ): VaccineStockBatch {
        $batch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => 'DISPATCH-'.$item->request_item_id,
            'received_date' => today()->toDateString(),
            'expiry_date' => today()->addYear()->toDateString(),
        ]);
        $dispatchTypeId = MasterDataItem::query()
            ->where('key', 'dispatch')
            ->whereHas('category', fn ($query) => $query->where('key', 'stock-transaction-type'))
            ->value('id');
        VaccineStockTransaction::create([
            'batch_id' => $batch->batch_id,
            'transaction_type_value_id' => $dispatchTypeId,
            'quantity_change' => -$quantity,
            'reference_type' => 'vaccine_request',
            'reference_id' => $request->request_id,
            'performed_by_user_id' => $worker->id,
            'transaction_date' => now(),
        ]);

        return $batch;
    }

    private function createCentralBatch(
        Vaccine $vaccine,
        VaccineRequestItem $item,
        int $quantity
    ): VaccineStockBatch {
        $batch = VaccineStockBatch::create([
            'vaccine_id' => $vaccine->vaccine_id,
            'batch_number' => 'CENTRAL-'.$item->request_item_id,
            'received_date' => today()->toDateString(),
            'expiry_date' => today()->addYear()->toDateString(),
        ]);
        VaccineStock::create([
            'batch_id' => $batch->batch_id,
            'quantity_on_hand' => $quantity,
        ]);

        return $batch;
    }
}
