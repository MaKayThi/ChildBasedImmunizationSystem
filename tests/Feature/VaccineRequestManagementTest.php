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
