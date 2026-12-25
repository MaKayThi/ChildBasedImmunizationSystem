<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\District;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Models\Vaccine;
use App\Models\VaccineRequest;
use App\Models\VaccineRequestItem;
use App\Models\VaccinationSession;
use App\Models\Ward;
use Database\Seeders\MasterDataCategorySeeder;
use Database\Seeders\MasterDataItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VaccineRequestManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_list_filters_by_status_and_links_to_request_details(): void
    {
        $manager = $this->createRequestManager();
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);
        $ward = $this->createWard();
        $bcg = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $pending = $this->createRequest('pending', 'Nyein', $ward, $bcg);
        $approved = $this->createRequest('approved', 'Aung', $ward, $bcg);

        $this->actingAs($manager)
            ->get(route('role.dashboard', ['roleSlug' => 'request-manager']))
            ->assertOk()
            ->assertSee('href="'.route('role.vaccine-requests.index', ['roleSlug' => 'request-manager']).'"', false);

        $this->get(route('role.vaccine-requests.index', ['roleSlug' => 'request-manager']))
            ->assertOk()
            ->assertSee('Vaccine Requests')
            ->assertSee('Total Requests')
            ->assertSee('Pending Review')
            ->assertSee('Approved Requests')
            ->assertSee('REQ-'.str_pad((string) $pending->request_id, 5, '0', STR_PAD_LEFT))
            ->assertSee('Nyein')
            ->assertSee('Aung')
            ->assertSee('href="'.route('role.vaccine-requests.show', [
                'roleSlug' => 'request-manager',
                'vaccineRequest' => $pending->request_id,
            ]).'"', false);

        $this->get(route('role.vaccine-requests.index', [
            'roleSlug' => 'request-manager',
            'status' => 'pending',
            'search' => 'Nyein',
        ]))
            ->assertOk()
            ->assertSee('Nyein')
            ->assertDontSee('Aung')
            ->assertDontSee('REQ-'.str_pad((string) $approved->request_id, 5, '0', STR_PAD_LEFT));

        $this->get(route('role.vaccine-requests.show', [
            'roleSlug' => 'request-manager',
            'vaccineRequest' => $pending->request_id,
        ]))
            ->assertOk()
            ->assertSee('Request Information')
            ->assertSee('Requested Vaccines')
            ->assertSee('To partially approve, enter fewer doses than requested')
            ->assertSee('Partially Approve Request')
            ->assertSee('BCG');
    }

    public function test_admin_can_partially_approve_requested_vaccine_quantities(): void
    {
        $manager = $this->createRequestManager();
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);
        $ward = $this->createWard();
        $vaccine = Vaccine::create(['vaccine_name' => 'OPV', 'is_active' => true]);
        $request = $this->createRequest('pending', 'Health Worker', $ward, $vaccine);
        $item = $request->items()->firstOrFail();
        $statusCategory = MasterDataCategory::query()->where('key', 'status')->firstOrFail();
        $partiallyApprovedStatus = MasterDataItem::query()
            ->where('master_data_category_id', $statusCategory->id)
            ->where('key', 'partially_approved')
            ->firstOrFail();

        $this->actingAs($manager)
            ->post(route('role.vaccine-requests.approve', [
                'roleSlug' => 'request-manager',
                'vaccineRequest' => $request->request_id,
            ]), [
                'approved_quantities' => [
                    $item->request_item_id => 20,
                ],
            ])
            ->assertRedirect(route('role.vaccine-requests.show', [
                'roleSlug' => 'request-manager',
                'vaccineRequest' => $request->request_id,
            ]))
            ->assertSessionHas('success', 'Vaccine request partially approved successfully.');

        $this->assertDatabaseHas('vaccine_request_items', [
            'request_item_id' => $item->request_item_id,
            'approved_quantity' => 20,
        ]);
        $this->assertDatabaseHas('vaccine_requests', [
            'request_id' => $request->request_id,
            'status_value_id' => $partiallyApprovedStatus->id,
        ]);
    }

    public function test_admin_can_view_session_and_request_time_requirement_snapshots(): void
    {
        $manager = $this->createRequestManager();
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);
        $ward = $this->createWard();
        $vaccine = Vaccine::create(['vaccine_name' => 'BCG', 'is_active' => true]);
        $request = $this->createRequest('pending', 'Health Worker', $ward, $vaccine);
        $session = VaccinationSession::create([
            'created_by_user_id' => $request->requested_by_user_id,
            'session_name' => 'Session Request Outreach',
            'session_date' => today()->addWeek()->toDateString(),
            'village_id' => $ward->id,
            'status_value_id' => MasterDataItem::query()->where('key', 'planned')->value('id'),
            'session_type' => 'catch_up',
            'created_at' => now(),
        ]);
        $request->session_id = $session->session_id;
        $request->target_children_count = 3;
        $request->needed_by_date = $session->session_date;
        $request->save();
        $item = $request->items()->firstOrFail();
        $item->children_requiring_count = 2;
        $item->required_doses = 4;
        $item->available_stock = 1;
        $item->save();

        $this->actingAs($manager)
            ->get(route('role.vaccine-requests.show', [
                'roleSlug' => 'request-manager',
                'vaccineRequest' => $request->request_id,
            ]))
            ->assertOk()
            ->assertSee('Session Request Outreach')
            ->assertSee($session->session_date->format('d M Y'))
            ->assertSee('Target Children Count')
            ->assertSee('2 children requiring')
            ->assertSee('4 required')
            ->assertSee('1 available at request');
    }

    public function test_admin_can_reject_a_vaccine_request_with_a_reason(): void
    {
        $manager = $this->createRequestManager();
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);
        $ward = $this->createWard();
        $vaccine = Vaccine::create(['vaccine_name' => 'OPV', 'is_active' => true]);
        $request = $this->createRequest('pending', 'Health Worker', $ward, $vaccine);

        $this->actingAs($manager)
            ->post(route('role.vaccine-requests.reject', [
                'roleSlug' => 'request-manager',
                'vaccineRequest' => $request->request_id,
            ]), [
                'reason' => 'The central stock is not available for this session.',
            ])
            ->assertRedirect(route('role.vaccine-requests.show', [
                'roleSlug' => 'request-manager',
                'vaccineRequest' => $request->request_id,
            ]))
            ->assertSessionHas('success', 'Vaccine request rejected successfully.');

        $this->assertDatabaseHas('vaccine_requests', [
            'request_id' => $request->request_id,
            'status_value_id' => MasterDataItem::query()->where('key', 'rejected')->value('id'),
        ]);
    }

    public function test_filtered_request_export_downloads_csv(): void
    {
        $manager = $this->createRequestManager();
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);
        $ward = $this->createWard();
        $vaccine = Vaccine::create(['vaccine_name' => 'OPV', 'is_active' => true]);
        $request = $this->createRequest('pending', 'Health Worker', $ward, $vaccine);

        $response = $this->actingAs($manager)
            ->get(route('role.vaccine-requests.export', [
                'roleSlug' => 'request-manager',
                'status' => 'pending',
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Request ID', $csv);
        $this->assertStringContainsString('REQ-'.str_pad((string) $request->request_id, 5, '0', STR_PAD_LEFT), $csv);
        $this->assertStringContainsString('Health Worker', $csv);
        $this->assertStringContainsString('OPV', $csv);
    }

    private function createRequestManager(): User
    {
        $permission = Permission::create(['name' => 'manage master data', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'request-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $manager = User::factory()->create();
        $manager->assignRole($role);

        return $manager;
    }

    private function createWard(): Ward
    {
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $state = State::create(['country_id' => $country->id, 'source_id' => 'test-state', 'name' => 'Test State']);
        $district = District::create(['state_id' => $state->id, 'source_id' => 'test-district', 'name' => 'Test District']);
        $township = Township::create([
            'district_id' => $district->id,
            'source_id' => 'test-township',
            'name' => 'Test Township',
        ]);

        return $township->wards()->create([
            'source_id' => 'test-ward',
            'name' => 'Test Village',
        ]);
    }

    private function createRequest(string $statusKey, string $healthWorkerName, Ward $ward, Vaccine $vaccine): VaccineRequest
    {
        $category = MasterDataCategory::query()->where('key', 'status')->firstOrFail();
        $status = MasterDataItem::query()
            ->where('master_data_category_id', $category->id)
            ->where('key', $statusKey)
            ->firstOrFail();
        $requester = User::factory()->create([
            'first_name' => $healthWorkerName,
            'last_name' => 'Worker',
        ]);

        $vaccineRequest = VaccineRequest::create([
            'village_id' => $ward->id,
            'requested_by_user_id' => $requester->id,
            'needed_by_date' => today()->addWeek(),
            'status_value_id' => $status->id,
            'notes' => 'Routine stock request',
        ]);

        VaccineRequestItem::create([
            'request_id' => $vaccineRequest->request_id,
            'vaccine_id' => $vaccine->vaccine_id,
            'requested_quantity' => 50,
        ]);

        return $vaccineRequest;
    }
}
