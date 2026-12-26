<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CampaignActivity;
use App\Models\CampaignAggregateTally;
use App\Models\CampaignAssessment;
use App\Models\CampaignAssessmentWaiver;
use App\Models\CampaignAssignment;
use App\Models\CampaignIndividualRecord;
use App\Models\CampaignIntervention;
use App\Models\CampaignPlanApproval;
use App\Models\CampaignTarget;
use App\Models\CampaignWard;
use App\Models\Country;
use App\Models\Disease;
use App\Models\District;
use App\Models\Intervention;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\State;
use App\Models\Township;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Database\Seeders\MasterDataCategorySeeder;
use Database\Seeders\MasterDataItemSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class CampaignActivityRecordingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_health_worker_can_record_individual_and_aggregate_activities(): void
    {
        $fixture = $this->campaignFixture();
        $roleSlug = $fixture['roleSlug'];
        $assignment = $fixture['assignment'];
        $this->actingAs($fixture['worker'])
            ->withSession(['active_role_id' => $fixture['role']->getKey()]);

        $showRoute = $this->roleRoute('role.my-campaigns.show', $roleSlug, [
            'assignment' => $assignment->campaign_assignment_id,
        ]);
        $this->get($showRoute)
            ->assertOk()
            ->assertSee('Record campaign activity')
            ->assertSee('Participant Reference')
            ->assertSee('Total quantity');

        $this->post($this->activityRoute($roleSlug, $assignment), [
            'recording_type' => 'individual',
            'campaign_intervention_id' => $fixture['individual']->campaign_intervention_id,
            'outcome_key' => 'vaccinated',
            'activity_notes' => 'First visit.',
        ])->assertRedirect($showRoute);

        $firstRecord = CampaignIndividualRecord::query()
            ->whereHas(
                'campaignActivity',
                fn ($activities) => $activities->where(
                    'campaign_assignment_id',
                    $assignment->campaign_assignment_id
                )
            )
            ->orderByDesc('campaign_individual_record_id')
            ->firstOrFail();
        $this->assertMatchesRegularExpression('/^P-[0-9A-HJKMNP-TV-Z]{26}$/', $firstRecord->participant_ref);

        $this->post($this->activityRoute($roleSlug, $assignment), [
            'recording_type' => 'individual',
            'campaign_intervention_id' => $fixture['individual']->campaign_intervention_id,
            'participant_ref' => $firstRecord->participant_ref,
            'outcome_key' => 'referred',
        ])->assertRedirect($showRoute);

        $this->assertSame(
            2,
            CampaignIndividualRecord::query()
                ->where('participant_ref', $firstRecord->participant_ref)
                ->whereHas(
                    'campaignActivity',
                    fn ($activities) => $activities->where(
                        'campaign_assignment_id',
                        $assignment->campaign_assignment_id
                    )
                )
                ->count()
        );

        $this->post($this->activityRoute($roleSlug, $assignment), [
            'recording_type' => 'aggregate',
            'campaign_intervention_id' => $fixture['aggregate']->campaign_intervention_id,
            'metric_key' => 'people-reached',
            'category' => 'adults',
            'unit' => 'people',
            'quantity' => 42,
        ])->assertRedirect($showRoute);

        $this->assertSame(
            3,
            CampaignActivity::query()
                ->where('campaign_assignment_id', $assignment->campaign_assignment_id)
                ->count()
        );
        $this->assertDatabaseHas('campaign_aggregate_tallies', [
            'metric_key' => 'people-reached',
            'category' => 'adults',
            'unit' => 'people',
            'quantity' => 42,
        ]);
        $this->assertSame(
            1,
            CampaignAggregateTally::query()
                ->whereHas(
                    'campaignActivity',
                    fn ($activities) => $activities->where(
                        'campaign_assignment_id',
                        $assignment->campaign_assignment_id
                    )
                )
                ->count()
        );
    }

    public function test_health_worker_can_save_edit_submit_and_revise_campaign_assessments(): void
    {
        $fixture = $this->campaignFixture();
        $assignment = $fixture['assignment'];
        $configuration = $fixture['individual'];
        $configuration->update(['assessment_required' => true]);
        $this->actingAs($fixture['worker'])
            ->withSession(['active_role_id' => $fixture['role']->getKey()]);

        $showRoute = $this->roleRoute('role.my-campaigns.show', $fixture['roleSlug'], [
            'assignment' => $assignment->campaign_assignment_id,
        ]);
        $createRoute = $this->roleRoute('role.my-campaigns.assessments.create', $fixture['roleSlug'], [
            'assignment' => $assignment->campaign_assignment_id,
        ]);
        $this->get($showRoute)
            ->assertOk()
            ->assertSee('Campaign Assessment')
            ->assertSee($configuration->intervention->name)
            ->assertSee('Create Assessment');
        $this->get($createRoute)
            ->assertOk()
            ->assertSee('Create Campaign Assessment')
            ->assertSee('Estimated Target Population')
            ->assertDontSee($fixture['aggregate']->intervention->name);

        $storeRoute = $this->roleRoute('role.my-campaigns.assessments.store', $fixture['roleSlug'], [
            'assignment' => $assignment->campaign_assignment_id,
        ]);
        $incompleteDraft = $this->assessmentData($configuration, 'draft', 40);
        $incompleteDraft['estimates'][0]['estimated_target_count'] = '';
        $this->post($storeRoute, $incompleteDraft)
            ->assertSessionHasErrors('estimates.0.estimated_target_count');
        $this->assertDatabaseMissing('campaign_assessments', [
            'campaign_assignment_id' => $assignment->campaign_assignment_id,
        ]);

        $draftData = $this->assessmentData($configuration, 'draft', 40);
        $this->post($storeRoute, $draftData)->assertRedirect($showRoute);

        $assessment = CampaignAssessment::query()
            ->where('campaign_assignment_id', $assignment->campaign_assignment_id)
            ->firstOrFail();
        $this->assertSame('draft', $assessment->status->key);
        $this->assertDatabaseHas('campaign_assessment_interventions', [
            'campaign_assessment_id' => $assessment->campaign_assessment_id,
            'campaign_intervention_id' => $configuration->campaign_intervention_id,
            'estimated_target_count' => 40,
        ]);

        $editRoute = $this->roleRoute('role.my-campaigns.assessments.edit', $fixture['roleSlug'], [
            'assignment' => $assignment->campaign_assignment_id,
            'assessment' => $assessment->campaign_assessment_id,
        ]);
        $updateRoute = $this->roleRoute('role.my-campaigns.assessments.update', $fixture['roleSlug'], [
            'assignment' => $assignment->campaign_assignment_id,
            'assessment' => $assessment->campaign_assessment_id,
        ]);
        $this->get($editRoute)
            ->assertOk()
            ->assertSee('Edit Draft Assessment')
            ->assertSee('value="40"', false);
        $this->put($updateRoute, $this->assessmentData($configuration, 'draft', 42))
            ->assertRedirect($showRoute);
        $missingEstimate = $this->assessmentData($configuration, 'submit', 44);
        unset($missingEstimate['estimates'][0]['estimated_target_count']);
        $this->put($updateRoute, $missingEstimate)
            ->assertSessionHasErrors('estimates.0.estimated_target_count');
        $this->assertSame('draft', $assessment->fresh()->status->key);
        $this->put($updateRoute, $this->assessmentData($configuration, 'submit', 45))
            ->assertRedirect($showRoute);

        $assessment->refresh();
        $this->assertSame('submitted', $assessment->status->key);
        $this->assertDatabaseHas('campaign_assessment_interventions', [
            'campaign_assessment_id' => $assessment->campaign_assessment_id,
            'campaign_intervention_id' => $configuration->campaign_intervention_id,
            'estimated_target_count' => 45,
        ]);
        $this->get($showRoute)
            ->assertOk()
            ->assertSee('Revision 1')
            ->assertSee('Submitted')
            ->assertSee('45')
            ->assertDontSee('Edit Draft Assessment')
            ->assertDontSee('Create Assessment');
        $this->put($updateRoute, $this->assessmentData($configuration, 'draft', 50))
            ->assertNotFound();

        $assessment->update([
            'status_value_id' => $this->masterDataStatus('returned')->id,
            'reviewed_by_user_id' => $fixture['admin']->id,
            'reviewed_at' => now(),
            'review_notes' => 'Please verify the target estimate.',
        ]);
        $this->get($showRoute)
            ->assertOk()
            ->assertSee('Please verify the target estimate.')
            ->assertSee('Correct Returned Assessment');
        $this->get($editRoute)
            ->assertOk()
            ->assertSee('Correct Returned Assessment')
            ->assertSee('Please verify the target estimate.')
            ->assertSee('value="45"', false);

        $this->put($updateRoute, $this->assessmentData($configuration, 'draft', 48))
            ->assertRedirect($showRoute);
        $revision = CampaignAssessment::query()
            ->where('campaign_assignment_id', $assignment->campaign_assignment_id)
            ->where('revision', 2)
            ->firstOrFail();
        $this->assertSame('draft', $revision->status->key);
        $this->assertSame(
            $assessment->campaign_assessment_id,
            $revision->supersedes_assessment_id
        );
        $this->put(
            $this->roleRoute('role.my-campaigns.assessments.update', $fixture['roleSlug'], [
                'assignment' => $assignment->campaign_assignment_id,
                'assessment' => $revision->campaign_assessment_id,
            ]),
            $this->assessmentData($configuration, 'submit', 48)
        )->assertRedirect($showRoute);

        $revision->refresh();
        $this->assertSame('submitted', $revision->status->key);
        $this->get($showRoute)
            ->assertOk()
            ->assertSee('Revision 1')
            ->assertSee('Revision 2')
            ->assertSee('Please verify the target estimate.')
            ->assertSee('48');
    }

    public function test_recording_mode_mismatch_and_unassigned_campaign_access_are_rejected(): void
    {
        $fixture = $this->campaignFixture();
        $roleSlug = $fixture['roleSlug'];
        $assignment = $fixture['assignment'];
        $this->actingAs($fixture['worker'])
            ->withSession(['active_role_id' => $fixture['role']->getKey()]);

        $this->post($this->activityRoute($roleSlug, $assignment), [
            'recording_type' => 'both',
            'campaign_intervention_id' => $fixture['aggregate']->campaign_intervention_id,
        ])->assertSessionHasErrors('recording_type');
        $this->assertSame(
            0,
            CampaignActivity::query()
                ->where('campaign_assignment_id', $assignment->campaign_assignment_id)
                ->count()
        );

        $this->post($this->activityRoute($roleSlug, $assignment), [
            'recording_type' => 'individual',
            'campaign_intervention_id' => $fixture['aggregate']->campaign_intervention_id,
            'outcome_key' => 'vaccinated',
        ])->assertSessionHasErrors('campaign_intervention_id');
        $this->assertSame(
            0,
            CampaignActivity::query()
                ->where('campaign_assignment_id', $assignment->campaign_assignment_id)
                ->count()
        );

        $unassignedWorker = User::factory()->create(['is_active' => true]);
        $unassignedWorker->assignRole($fixture['role']);
        $this->actingAs($unassignedWorker)
            ->withSession(['active_role_id' => $fixture['role']->getKey()])
            ->get($this->roleRoute('role.my-campaigns.show', $roleSlug, [
                'assignment' => $assignment->campaign_assignment_id,
            ]))
            ->assertNotFound();
        $this->get($this->roleRoute('role.my-campaigns.assessments.create', $roleSlug, [
            'assignment' => $assignment->campaign_assignment_id,
        ]))->assertNotFound();

        $parentRole = Role::query()->firstOrCreate([
            'name' => 'Parent / Guardian',
            'guard_name' => 'web',
        ]);
        $parent = User::factory()->create();
        $parent->assignRole($parentRole);
        $this->actingAs($parent)
            ->withSession(['active_role_id' => $parentRole->getKey()])
            ->get($this->roleRoute(
                'role.my-campaigns.index',
                AdminDashboardAccess::slugFor($parentRole)
            ))
            ->assertForbidden();
    }

    private function campaignFixture(): array
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);

        $role = Role::query()->firstOrCreate([
            'name' => 'Health Worker',
            'guard_name' => 'web',
        ]);
        $worker = User::factory()->create(['is_active' => true]);
        $worker->assignRole($role);
        $admin = User::factory()->create();
        $disease = Disease::query()->create([
            'name' => 'Recording Test Disease',
            'slug' => 'recording-test-'.Str::lower(Str::random(12)),
            'is_active' => true,
        ]);
        $campaign = Campaign::query()->create([
            'campaign_code' => 'REC-'.Str::upper(Str::random(12)),
            'name' => 'Campaign Recording Test',
            'campaign_type' => 'preventive',
            'disease_id' => $disease->disease_id,
            'starts_on' => today(),
            'ends_on' => today()->addWeek(),
            'status_value_id' => $this->masterDataStatus('active')->id,
            'created_by_user_id' => $admin->id,
        ]);
        [$ward] = $this->createWard();
        $campaignWard = CampaignWard::query()->create([
            'campaign_id' => $campaign->campaign_id,
            'ward_id' => $ward->id,
        ]);
        $assignment = CampaignAssignment::query()->create([
            'campaign_ward_id' => $campaignWard->campaign_ward_id,
            'health_worker_id' => $worker->id,
            'assignment_version' => 1,
            'status_value_id' => $this->masterDataStatus('active')->id,
            'assigned_by_user_id' => $admin->id,
            'assigned_at' => now(),
        ]);
        $individual = $this->createIntervention($campaign, 'individual');
        $aggregate = $this->createIntervention($campaign, 'aggregate');
        $plan = CampaignPlanApproval::query()->create([
            'campaign_id' => $campaign->campaign_id,
            'plan_version' => 1,
            'status_value_id' => $this->masterDataStatus('approved')->id,
            'submitted_by_user_id' => $admin->id,
            'reviewed_by_user_id' => $admin->id,
            'submitted_at' => now(),
            'reviewed_at' => now(),
        ]);

        foreach ([$individual, $aggregate] as $configuration) {
            $waiver = CampaignAssessmentWaiver::query()->create([
                'campaign_ward_id' => $campaignWard->campaign_ward_id,
                'campaign_intervention_id' => $configuration->campaign_intervention_id,
                'decision' => 'waive',
                'reason' => 'Fixture source for approved target.',
                'recorded_by_user_id' => $admin->id,
                'recorded_at' => now(),
            ]);
            CampaignTarget::query()->create([
                'campaign_plan_approval_id' => $plan->campaign_plan_approval_id,
                'campaign_ward_id' => $campaignWard->campaign_ward_id,
                'campaign_intervention_id' => $configuration->campaign_intervention_id,
                'target_count' => 100,
                'source_waiver_id' => $waiver->campaign_assessment_waiver_id,
                'created_by_user_id' => $admin->id,
            ]);
        }

        return [
            'worker' => $worker,
            'admin' => $admin,
            'role' => $role,
            'roleSlug' => AdminDashboardAccess::slugFor($role),
            'assignment' => $assignment,
            'individual' => $individual,
            'aggregate' => $aggregate,
        ];
    }

    private function createIntervention(Campaign $campaign, string $recordingMode): CampaignIntervention
    {
        $intervention = Intervention::query()->create([
            'name' => 'Recording '.$recordingMode.' intervention',
            'slug' => 'recording-'.$recordingMode.'-'.Str::lower(Str::random(12)),
            'is_active' => true,
        ]);

        return CampaignIntervention::query()->create([
            'campaign_id' => $campaign->campaign_id,
            'intervention_id' => $intervention->intervention_id,
            'assessment_required' => false,
            'resource_required' => false,
            'recording_mode' => $recordingMode,
            'is_active' => true,
        ]);
    }

    private function createWard(): array
    {
        $suffix = Str::lower(Str::random(10));
        $country = Country::query()->create([
            'iso2' => Str::upper(Str::random(2)),
            'iso3' => Str::upper(Str::random(3)),
            'name' => 'Recording Test Country '.$suffix,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id,
            'source_id' => 'recording-test-state-'.$suffix,
            'name' => 'Recording Test State '.$suffix,
        ]);
        $district = District::query()->create([
            'state_id' => $state->id,
            'source_id' => 'recording-test-district-'.$suffix,
            'name' => 'Recording Test District '.$suffix,
        ]);
        $township = Township::query()->create([
            'district_id' => $district->id,
            'source_id' => 'recording-test-township-'.$suffix,
            'name' => 'Recording Test Township '.$suffix,
        ]);

        return [
            $township->wards()->create([
                'source_id' => 'recording-test-ward-'.$suffix,
                'name' => 'Recording Test Ward '.$suffix,
            ]),
        ];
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
                'label' => Str::headline($key),
                'is_active' => true,
            ]
        );
    }

    private function activityRoute(string $roleSlug, CampaignAssignment $assignment): string
    {
        return $this->roleRoute('role.my-campaigns.activities.store', $roleSlug, [
            'assignment' => $assignment->campaign_assignment_id,
        ]);
    }

    private function assessmentData(
        CampaignIntervention $configuration,
        string $action,
        int $estimate
    ): array {
        return [
            'assessment_date' => today()->toDateString(),
            'assessment_method' => 'Community enumeration',
            'assessment_notes' => 'Assessment entered by the assigned Health Worker.',
            'action' => $action,
            'estimates' => [[
                'campaign_intervention_id' => $configuration->campaign_intervention_id,
                'estimated_target_count' => $estimate,
                'findings' => 'Estimated from Ward registers.',
                'risk_details' => 'Remote households require follow-up.',
            ]],
        ];
    }
}
