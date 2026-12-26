<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CampaignAssessmentWaiver;
use App\Models\CampaignIntervention;
use App\Models\CampaignPlanApproval;
use App\Models\CampaignResource;
use App\Models\CampaignResourceAllocation;
use App\Models\CampaignResourceMovement;
use App\Models\CampaignTarget;
use App\Models\CampaignWard;
use App\Models\Country;
use App\Models\Disease;
use App\Models\District;
use App\Models\Intervention;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Services\CampaignService;
use Database\Seeders\MasterDataCategorySeeder;
use Database\Seeders\MasterDataItemSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CampaignResourceAllocationDispatchCapTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dispatch_authorization_uses_effective_cap_and_all_historical_dispatches(): void
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);

        $admin = User::factory()->create();
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage master data',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->firstOrCreate([
            'name' => 'campaign-dispatch-cap-test-'.Str::lower(Str::random(12)),
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);
        $admin->assignRole($role);

        $statuses = [];
        foreach (['approved', 'draft', 'returned', 'submitted', 'cancelled'] as $key) {
            $statuses[$key] = $this->masterDataStatus($key);
        }

        [$wardOne, $wardTwo] = $this->createWards();
        $disease = Disease::query()->create([
            'name' => 'Dispatch Cap Test',
            'slug' => 'dispatch-cap-'.Str::lower(Str::random(12)),
            'is_active' => true,
        ]);
        $campaign = Campaign::query()->create([
            'campaign_code' => 'CAP-'.Str::upper(Str::random(12)),
            'name' => 'Dispatch Cap Test',
            'campaign_type' => 'preventive',
            'disease_id' => $disease->disease_id,
            'starts_on' => today(),
            'ends_on' => today()->addWeek(),
            'status_value_id' => $this->masterDataStatus('draft')->id,
            'created_by_user_id' => $admin->id,
        ]);

        $campaignWardOne = CampaignWard::query()->create([
            'campaign_id' => $campaign->campaign_id,
            'ward_id' => $wardOne->id,
        ]);
        $campaignWardTwo = CampaignWard::query()->create([
            'campaign_id' => $campaign->campaign_id,
            'ward_id' => $wardTwo->id,
        ]);
        $interventionOne = $this->createCampaignIntervention($campaign, 'cap-one');
        $interventionTwo = $this->createCampaignIntervention($campaign, 'cap-two');
        $resourceOne = $this->createResource('Cap Resource One');
        $resourceTwo = $this->createResource('Cap Resource Two');
        $plan = CampaignPlanApproval::query()->create([
            'campaign_id' => $campaign->campaign_id,
            'plan_version' => 1,
            'status_value_id' => $statuses['approved']->id,
            'submitted_by_user_id' => $admin->id,
            'reviewed_by_user_id' => $admin->id,
            'submitted_at' => now(),
            'reviewed_at' => now(),
        ]);

        $targets = [];
        foreach ([
            [$campaignWardOne, $interventionOne],
            [$campaignWardOne, $interventionTwo],
            [$campaignWardTwo, $interventionOne],
            [$campaignWardTwo, $interventionTwo],
        ] as [$campaignWard, $campaignIntervention]) {
            $waiver = CampaignAssessmentWaiver::query()->create([
                'campaign_ward_id' => $campaignWard->campaign_ward_id,
                'campaign_intervention_id' => $campaignIntervention->campaign_intervention_id,
                'decision' => 'waive',
                'reason' => 'Fixture source for dispatch-cap verification.',
                'recorded_by_user_id' => $admin->id,
                'recorded_at' => now(),
            ]);
            $target = CampaignTarget::query()->create([
                'campaign_plan_approval_id' => $plan->campaign_plan_approval_id,
                'campaign_ward_id' => $campaignWard->campaign_ward_id,
                'campaign_intervention_id' => $campaignIntervention->campaign_intervention_id,
                'target_count' => 100,
                'source_waiver_id' => $waiver->campaign_assessment_waiver_id,
                'adjustment_reason' => 'Fixture target source.',
                'created_by_user_id' => $admin->id,
            ]);
            $targets[$campaignWard->campaign_ward_id.':'.$campaignIntervention->campaign_intervention_id] = $target;
        }

        $createSeries = function (
            CampaignWard $campaignWard,
            CampaignIntervention $campaignIntervention,
            CampaignResource $resource,
            array $versions
        ) use ($statuses, $targets): array {
            $created = [];
            $supersedesId = null;

            foreach ($versions as $index => [$statusKey, $approvedQuantity]) {
                $allocation = CampaignResourceAllocation::query()->create([
                    'campaign_ward_id' => $campaignWard->campaign_ward_id,
                    'campaign_intervention_id' => $campaignIntervention->campaign_intervention_id,
                    'campaign_resource_id' => $resource->campaign_resource_id,
                    'campaign_target_id' => $targets[
                        $campaignWard->campaign_ward_id.':'.$campaignIntervention->campaign_intervention_id
                    ]->campaign_target_id,
                    'allocation_version' => $index + 1,
                    'status_value_id' => $statuses[$statusKey]->id,
                    'planned_quantity' => $approvedQuantity ?? 50,
                    'approved_quantity' => $approvedQuantity,
                    'required_before_start_quantity' => 0,
                    'supersedes_allocation_id' => $supersedesId,
                ]);
                $created[] = $allocation;
                $supersedesId = $allocation->campaign_resource_allocation_id;
            }

            return $created;
        };
        $recordMovement = function (
            CampaignResourceAllocation $allocation,
            string $eventType,
            string $location,
            int $quantity
        ) use ($admin): CampaignResourceMovement {
            return CampaignResourceMovement::query()->create([
                'campaign_resource_allocation_id' => $allocation->campaign_resource_allocation_id,
                'recorded_by_user_id' => $admin->id,
                'event_type' => $eventType,
                'stock_location' => $location,
                'quantity_change' => $quantity,
                'idempotency_key' => (string) Str::uuid(),
                'movement_at' => now(),
            ]);
        };
        $service = app(CampaignService::class);

        $caseA = $createSeries($campaignWardOne, $interventionOne, $resourceOne, [
            ['approved', 100],
            ['approved', 80],
        ]);
        $recordMovement($caseA[0], 'dispatch', 'central', -25);
        $recordMovement($caseA[1], 'dispatch', 'central', -15);
        $recordMovement($caseA[0], 'receipt', 'ward', 7);
        $recordMovement($caseA[0], 'use', 'ward', -4);
        $recordMovement($caseA[0], 'waste', 'ward', -3);
        $recordMovement($caseA[0], 'return', 'ward', -2);
        $recordMovement($caseA[0], 'return_receipt', 'central', 2);
        $recordMovement($caseA[0], 'adjustment', 'central', 99);

        $this->assertSame(
            80,
            (int) $service->effectiveCampaignResourceAllocation(
                $campaignWardOne->campaign_ward_id,
                $interventionOne->campaign_intervention_id,
                $resourceOne->campaign_resource_id,
                $admin
            )->approved_quantity
        );
        $this->assertSame(
            40,
            $service->remainingDispatchQuantityForAllocation(
                $caseA[1]->campaign_resource_allocation_id,
                $admin
            )
        );
        $this->assertSame(
            $caseA[1]->campaign_resource_allocation_id,
            $service->assertCampaignAllocationAuthorizesDispatch(
                $caseA[1]->campaign_resource_allocation_id,
                $admin
            )->campaign_resource_allocation_id
        );
        $this->assertDispatchRejected($service, $caseA[0], $admin);

        $caseB = $createSeries($campaignWardOne, $interventionOne, $resourceTwo, [
            ['approved', 100],
            ['approved', 80],
        ]);
        $recordMovement($caseB[0], 'dispatch', 'central', -40);
        $recordMovement($caseB[1], 'dispatch', 'central', -50);
        $this->assertSame(
            0,
            $service->remainingDispatchQuantityForAllocation(
                $caseB[1]->campaign_resource_allocation_id,
                $admin
            )
        );
        $this->assertDispatchRejected($service, $caseB[1], $admin);

        $caseC = $createSeries($campaignWardOne, $interventionTwo, $resourceOne, [
            ['approved', 70],
            ['approved', 80],
            ['approved', 100],
        ]);
        $recordMovement($caseC[0], 'dispatch', 'central', -20);
        $recordMovement($caseC[1], 'dispatch', 'central', -15);
        $this->assertSame(
            65,
            $service->remainingDispatchQuantityForAllocation(
                $caseC[2]->campaign_resource_allocation_id,
                $admin
            )
        );

        $caseD = $createSeries($campaignWardTwo, $interventionOne, $resourceOne, [
            ['approved', 100],
            ['draft', null],
            ['returned', null],
        ]);
        $recordMovement($caseD[0], 'dispatch', 'central', -40);
        $this->assertSame(
            60,
            $service->remainingDispatchQuantityForAllocation(
                $caseD[2]->campaign_resource_allocation_id,
                $admin
            )
        );
        $this->assertDispatchRejected($service, $caseD[1], $admin);
        $this->assertDispatchRejected($service, $caseD[2], $admin);
        $this->assertSame(
            $caseD[0]->campaign_resource_allocation_id,
            $service->assertCampaignAllocationAuthorizesDispatch(
                $caseD[0]->campaign_resource_allocation_id,
                $admin
            )->campaign_resource_allocation_id
        );

        $caseE = $createSeries($campaignWardTwo, $interventionOne, $resourceTwo, [
            ['approved', 100],
            ['cancelled', null],
        ]);
        $recordMovement($caseE[0], 'dispatch', 'central', -40);
        $movementCountBefore = $service
            ->resourceMovementHistoryForAllocation($caseE[0]->campaign_resource_allocation_id)
            ->count();
        $this->assertNull($service->effectiveCampaignResourceAllocation(
            $campaignWardTwo->campaign_ward_id,
            $interventionOne->campaign_intervention_id,
            $resourceTwo->campaign_resource_id,
            $admin
        ));
        $this->assertSame(
            0,
            $service->remainingDispatchQuantityForAllocation(
                $caseE[0]->campaign_resource_allocation_id,
                $admin
            )
        );
        $this->assertDispatchRejected($service, $caseE[0], $admin);
        $this->assertSame(
            $movementCountBefore,
            $service->resourceMovementHistoryForAllocation(
                $caseE[0]->campaign_resource_allocation_id
            )->count()
        );

        $caseFOne = $createSeries($campaignWardTwo, $interventionTwo, $resourceOne, [
            ['approved', 40],
        ]);
        $caseFTwo = $createSeries($campaignWardTwo, $interventionTwo, $resourceTwo, [
            ['approved', 60],
        ]);
        $recordMovement($caseFOne[0], 'dispatch', 'central', -10);
        $recordMovement($caseFTwo[0], 'dispatch', 'central', -5);
        $this->assertSame(
            30,
            $service->remainingDispatchQuantityForAllocation(
                $caseFOne[0]->campaign_resource_allocation_id,
                $admin
            )
        );
        $this->assertSame(
            55,
            $service->remainingDispatchQuantityForAllocation(
                $caseFTwo[0]->campaign_resource_allocation_id,
                $admin
            )
        );
    }

    private function masterDataStatus(string $key): MasterDataItem
    {
        $category = MasterDataCategory::query()
            ->where('key', 'status')
            ->firstOrFail();

        return MasterDataItem::query()->firstOrCreate(
            [
                'master_data_category_id' => $category->id,
                'key' => $key,
            ],
            [
                'value' => Str::headline($key),
                'is_active' => true,
            ]
        );
    }

    private function createWards(): array
    {
        $suffix = Str::lower(Str::random(10));
        $country = Country::query()->create([
            'iso2' => Str::upper(Str::random(2)),
            'iso3' => Str::upper(Str::random(3)),
            'name' => 'Campaign Test '.$suffix,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id,
            'source_id' => 'campaign-test-state-'.$suffix,
            'name' => 'Campaign Test State '.$suffix,
        ]);
        $district = District::query()->create([
            'state_id' => $state->id,
            'source_id' => 'campaign-test-district-'.$suffix,
            'name' => 'Campaign Test District '.$suffix,
        ]);
        $township = Township::query()->create([
            'district_id' => $district->id,
            'source_id' => 'campaign-test-township-'.$suffix,
            'name' => 'Campaign Test Township '.$suffix,
        ]);

        return [
            $township->wards()->create([
                'source_id' => 'campaign-test-ward-one-'.$suffix,
                'name' => 'Campaign Test Ward One '.$suffix,
            ]),
            $township->wards()->create([
                'source_id' => 'campaign-test-ward-two-'.$suffix,
                'name' => 'Campaign Test Ward Two '.$suffix,
            ]),
        ];
    }

    private function createCampaignIntervention(Campaign $campaign, string $suffix): CampaignIntervention
    {
        $intervention = Intervention::query()->create([
            'name' => 'Campaign Test '.$suffix,
            'slug' => $suffix.'-'.Str::lower(Str::random(10)),
            'is_active' => true,
        ]);

        return CampaignIntervention::query()->create([
            'campaign_id' => $campaign->campaign_id,
            'intervention_id' => $intervention->intervention_id,
            'assessment_required' => false,
            'resource_required' => true,
            'recording_mode' => 'aggregate',
            'is_active' => true,
        ]);
    }

    private function createResource(string $name): CampaignResource
    {
        return CampaignResource::query()->create([
            'resource_kind' => 'non_vaccine',
            'name' => $name.' '.Str::lower(Str::random(10)),
            'unit' => 'dose',
            'is_active' => true,
        ]);
    }

    private function assertDispatchRejected(
        CampaignService $service,
        CampaignResourceAllocation $allocation,
        User $admin
    ): void {
        try {
            $service->assertCampaignAllocationAuthorizesDispatch(
                $allocation->campaign_resource_allocation_id,
                $admin
            );
        } catch (ValidationException) {
            return;
        }

        $this->fail('A non-effective, cancelled, or exhausted allocation was authorized.');
    }
}
