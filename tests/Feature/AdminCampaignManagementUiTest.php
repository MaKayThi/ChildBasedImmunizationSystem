<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CampaignAssessment;
use App\Models\CampaignAssessmentIntervention;
use App\Models\CampaignAssignment;
use App\Models\CampaignIntervention;
use App\Models\CampaignPlanApproval;
use App\Models\CampaignWard;
use App\Models\Country;
use App\Models\Disease;
use App\Models\District;
use App\Models\HealthWorkerAssignment;
use App\Models\Intervention;
use App\Models\MasterDataItem;
use App\Models\Permission;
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

class AdminCampaignManagementUiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_manager_can_create_list_show_and_edit_campaigns_without_changing_protected_fields(): void
    {
        [$manager, $managerRole] = $this->campaignManager();
        $roleSlug = AdminDashboardAccess::slugFor($managerRole);
        $disease = Disease::query()->create([
            'name' => 'Campaign UI Disease',
            'slug' => 'campaign-ui-'.Str::lower(Str::random(12)),
            'is_active' => true,
        ]);
        $this->actingAs($manager)->withSession(['active_role_id' => $managerRole->getKey()]);

        $this->get($this->roleRoute('role.campaigns.index', $roleSlug, [
            'search' => 'no-match-'.Str::lower(Str::random(12)),
        ]))
            ->assertOk()
            ->assertSee('No campaigns match these filters');
        $this->get($this->roleRoute('role.campaigns.create', $roleSlug))
            ->assertOk()
            ->assertSee('Create Draft Campaign')
            ->assertSee($disease->name);

        $campaignCode = '  ui-'.Str::upper(Str::random(10)).'  ';
        $startsOn = today()->addDays(3)->toDateString();
        $endsOn = today()->addDays(10)->toDateString();
        $this->post($this->roleRoute('role.campaigns.store', $roleSlug), [
            'campaign_code' => $campaignCode,
            'name' => 'UI Campaign Draft',
            'campaign_type' => 'preventive',
            'disease_id' => $disease->disease_id,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'description' => 'Created through the Admin Campaign UI.',
        ])->assertRedirect();

        $normalizedCode = strtoupper(trim($campaignCode));
        $campaign = Campaign::query()
            ->where('campaign_code', $normalizedCode)
            ->firstOrFail();
        $this->assertSame($disease->disease_id, $campaign->disease_id);
        $campaign->load('status.category');
        $this->assertSame('draft', $campaign->status->key);
        $this->assertSame('status', $campaign->status->category->key);

        $this->get($this->roleRoute('role.campaigns.index', $roleSlug, [
            'search' => $normalizedCode,
        ]))
            ->assertOk()
            ->assertSee($normalizedCode)
            ->assertSee('UI Campaign Draft');

        $this->get($this->roleRoute('role.campaigns.show', $roleSlug, [
            'campaign' => $campaign->getKey(),
        ]))
            ->assertOk()
            ->assertSee($normalizedCode)
            ->assertSee('Created through the Admin Campaign UI.')
            ->assertSee('No interventions configured')
            ->assertSee('No campaign wards assigned')
            ->assertSee('No Health Workers assigned');

        $editRoute = $this->roleRoute('role.campaigns.edit', $roleSlug, [
            'campaign' => $campaign->getKey(),
        ]);
        $this->get($editRoute)
            ->assertOk()
            ->assertSee($normalizedCode)
            ->assertDontSee('name="campaign_code"', false)
            ->assertDontSee('name="status_value_id"', false);

        $updateRoute = $this->roleRoute('role.campaigns.update', $roleSlug, [
            'campaign' => $campaign->getKey(),
        ]);
        $this->put($updateRoute, [
            'name' => 'Updated Campaign Name',
            'campaign_type' => 'preventive',
            'disease_id' => $disease->disease_id,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'description' => 'Updated from the Admin UI.',
        ])->assertRedirect();
        $this->assertSame('Updated Campaign Name', $campaign->fresh()->name);

        $this->put($updateRoute, [
            'campaign_code' => 'TAMPERED-CODE',
            'status_value_id' => $this->masterDataStatus('cancelled')->id,
            'name' => 'Attempted protected update',
            'campaign_type' => 'preventive',
            'disease_id' => $disease->disease_id,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'description' => 'Must not be saved.',
        ])->assertSessionHasErrors(['campaign_code', 'status_value_id']);
        $this->assertSame($normalizedCode, $campaign->fresh()->campaign_code);
        $this->assertSame('draft', $campaign->fresh()->status->key);

        CampaignPlanApproval::query()->create([
            'campaign_id' => $campaign->campaign_id,
            'plan_version' => 1,
            'status_value_id' => $this->masterDataStatus('draft')->id,
        ]);

        $this->get($editRoute)
            ->assertOk()
            ->assertSee('Disease, campaign type, and period are locked');
        $this->put($updateRoute, [
            'name' => 'Attempted protected plan change',
            'campaign_type' => 'outbreak_response',
            'disease_id' => $disease->disease_id,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'description' => 'Must remain unchanged.',
        ])->assertSessionHasErrors('campaign');

        $campaign->update(['status_value_id' => $this->masterDataStatus('cancelled')->id]);
        $this->get($editRoute)->assertForbidden();
    }

    public function test_parent_and_health_worker_active_roles_cannot_access_campaign_management(): void
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage master data',
            'guard_name' => 'web',
        ]);

        foreach (['Parent / Guardian', 'Health Worker'] as $roleName) {
            $role = Role::query()->firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
            $role->givePermissionTo($permission);
            $user = User::factory()->create();
            $user->assignRole($role);
            $roleSlug = AdminDashboardAccess::slugFor($role);
            $this->actingAs($user)->withSession(['active_role_id' => $role->getKey()]);

            $this->get($this->roleRoute('role.campaigns.index', $roleSlug))->assertForbidden();
            $this->get($this->roleRoute('role.campaigns.create', $roleSlug))->assertForbidden();
            $this->post($this->roleRoute('role.campaigns.store', $roleSlug), [])->assertForbidden();
            $this->post($this->roleRoute('role.campaigns.interventions.store', $roleSlug, [
                'campaign' => 1,
            ]), [])->assertForbidden();
            $this->post($this->roleRoute('role.campaigns.wards.store', $roleSlug, [
                'campaign' => 1,
            ]), [])->assertForbidden();
            $this->patch($this->roleRoute('role.campaigns.interventions.update', $roleSlug, [
                'campaign' => 1,
                'campaignIntervention' => 1,
            ]), [])->assertForbidden();
            $this->delete($this->roleRoute('role.campaigns.interventions.destroy', $roleSlug, [
                'campaign' => 1,
                'campaignIntervention' => 1,
            ]))->assertForbidden();
            $this->delete($this->roleRoute('role.campaigns.wards.destroy', $roleSlug, [
                'campaign' => 1,
                'campaignWard' => 1,
            ]))->assertForbidden();
            $this->post($this->roleRoute('role.campaigns.assignments.store', $roleSlug, [
                'campaign' => 1,
            ]), [])->assertForbidden();
            $this->post($this->roleRoute('role.campaigns.assignments.end', $roleSlug, [
                'campaign' => 1,
                'assignment' => 1,
            ]), [])->assertForbidden();
            $this->post($this->roleRoute('role.campaigns.assessments.review', $roleSlug, [
                'campaign' => 1,
                'assessment' => 1,
            ]), ['decision' => 'approved'])->assertForbidden();
        }
    }

    public function test_manager_can_review_campaign_assessments_and_view_estimate_history(): void
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);
        [$manager, $managerRole] = $this->campaignManager();
        $roleSlug = AdminDashboardAccess::slugFor($managerRole);
        $worker = User::factory()->create(['is_active' => true]);
        $disease = Disease::query()->create([
            'name' => 'Campaign Assessment Disease',
            'slug' => 'campaign-assessment-'.Str::lower(Str::random(12)),
            'is_active' => true,
        ]);
        $campaign = Campaign::query()->create([
            'campaign_code' => 'ASSESS-'.Str::upper(Str::random(12)),
            'name' => 'Campaign Assessment Review Test',
            'campaign_type' => 'preventive',
            'disease_id' => $disease->disease_id,
            'starts_on' => today(),
            'ends_on' => today()->addWeek(),
            'status_value_id' => $this->masterDataStatus('draft')->id,
            'created_by_user_id' => $manager->id,
        ]);
        [$ward] = $this->createWardLocation();
        $campaignWard = CampaignWard::query()->create([
            'campaign_id' => $campaign->campaign_id,
            'ward_id' => $ward->id,
        ]);
        $intervention = Intervention::query()->create([
            'name' => 'Campaign Assessment Intervention',
            'slug' => 'campaign-assessment-intervention-'.Str::lower(Str::random(12)),
            'is_active' => true,
        ]);
        $campaignIntervention = CampaignIntervention::query()->create([
            'campaign_id' => $campaign->campaign_id,
            'intervention_id' => $intervention->intervention_id,
            'assessment_required' => true,
            'resource_required' => false,
            'recording_mode' => 'aggregate',
            'is_active' => true,
        ]);
        $assignment = CampaignAssignment::query()->create([
            'campaign_ward_id' => $campaignWard->campaign_ward_id,
            'health_worker_id' => $worker->id,
            'assignment_version' => 1,
            'status_value_id' => $this->masterDataStatus('active')->id,
            'assigned_by_user_id' => $manager->id,
            'assigned_at' => now(),
        ]);
        $assessment = CampaignAssessment::query()->create([
            'campaign_assignment_id' => $assignment->campaign_assignment_id,
            'revision' => 1,
            'status_value_id' => $this->masterDataStatus('submitted')->id,
            'assessment_date' => today(),
            'assessment_method' => 'Community enumeration',
            'assessment_notes' => 'Initial Ward population assessment.',
            'submitted_by_user_id' => $worker->id,
            'submitted_at' => now(),
        ]);
        CampaignAssessmentIntervention::query()->create([
            'campaign_assessment_id' => $assessment->campaign_assessment_id,
            'campaign_intervention_id' => $campaignIntervention->campaign_intervention_id,
            'estimated_target_count' => 120,
            'findings' => 'Population estimate based on household registers.',
            'risk_details' => 'Several remote settlements.',
        ]);
        $this->actingAs($manager)->withSession(['active_role_id' => $managerRole->getKey()]);
        $detailsRoute = $this->roleRoute('role.campaigns.show', $roleSlug, [
            'campaign' => $campaign->campaign_id,
        ]);
        $reviewRoute = $this->roleRoute('role.campaigns.assessments.review', $roleSlug, [
            'campaign' => $campaign->campaign_id,
            'assessment' => $assessment->campaign_assessment_id,
        ]);

        $this->get($detailsRoute)
            ->assertOk()
            ->assertSee('Campaign Assessments')
            ->assertSee($ward->name)
            ->assertSee($intervention->name)
            ->assertSee('Revision 1')
            ->assertSee('Community enumeration')
            ->assertSee('120')
            ->assertSee('Approve Assessment')
            ->assertSee('Reason for return');

        $this->post($reviewRoute, ['decision' => 'returned'])
            ->assertSessionHasErrors('review_notes');
        $this->assertSame('submitted', $assessment->fresh()->status->key);

        $this->post($reviewRoute, [
            'decision' => 'returned',
            'review_notes' => 'Please verify the remote settlement estimate.',
        ])->assertRedirect($detailsRoute);
        $this->assertSame('returned', $assessment->fresh()->status->key);
        $this->assertSame(
            'Please verify the remote settlement estimate.',
            $assessment->fresh()->review_notes
        );

        $revision = CampaignAssessment::query()->create([
            'campaign_assignment_id' => $assignment->campaign_assignment_id,
            'revision' => 2,
            'status_value_id' => $this->masterDataStatus('submitted')->id,
            'assessment_date' => today(),
            'assessment_method' => 'Updated community enumeration',
            'assessment_notes' => 'Updated population assessment.',
            'submitted_by_user_id' => $worker->id,
            'submitted_at' => now(),
            'supersedes_assessment_id' => $assessment->campaign_assessment_id,
        ]);
        CampaignAssessmentIntervention::query()->create([
            'campaign_assessment_id' => $revision->campaign_assessment_id,
            'campaign_intervention_id' => $campaignIntervention->campaign_intervention_id,
            'estimated_target_count' => 135,
            'findings' => 'Updated estimate includes remote settlements.',
        ]);

        $this->get($detailsRoute)
            ->assertOk()
            ->assertSee('Revision 1')
            ->assertSee('Revision 2')
            ->assertSee('Please verify the remote settlement estimate.')
            ->assertSee('Updated community enumeration')
            ->assertSee('135');

        $otherCampaign = Campaign::query()->create([
            'campaign_code' => 'OTHER-ASSESS-'.Str::upper(Str::random(10)),
            'name' => 'Other Assessment Campaign',
            'campaign_type' => 'preventive',
            'disease_id' => $disease->disease_id,
            'starts_on' => today(),
            'ends_on' => today()->addWeek(),
            'status_value_id' => $this->masterDataStatus('draft')->id,
            'created_by_user_id' => $manager->id,
        ]);
        $this->post($this->roleRoute('role.campaigns.assessments.review', $roleSlug, [
            'campaign' => $otherCampaign->campaign_id,
            'assessment' => $revision->campaign_assessment_id,
        ]), ['decision' => 'approved'])->assertNotFound();

        $revisionReviewRoute = $this->roleRoute('role.campaigns.assessments.review', $roleSlug, [
            'campaign' => $campaign->campaign_id,
            'assessment' => $revision->campaign_assessment_id,
        ]);
        $this->post($revisionReviewRoute, ['decision' => 'approved'])
            ->assertRedirect($detailsRoute);
        $revision->refresh();
        $this->assertSame('approved', $revision->status->key);
        $this->assertSame($manager->id, $revision->reviewed_by_user_id);
        $this->assertNotNull($revision->reviewed_at);

        $this->get($detailsRoute)
            ->assertOk()
            ->assertSee('Approved Target Estimate')
            ->assertSee('135');
    }

    public function test_manager_can_configure_campaign_interventions_and_wards_with_existing_rules(): void
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);
        [$manager, $managerRole] = $this->campaignManager();
        $roleSlug = AdminDashboardAccess::slugFor($managerRole);
        $disease = Disease::query()->create([
            'name' => 'Campaign Configuration Disease',
            'slug' => 'campaign-config-'.Str::lower(Str::random(12)),
            'is_active' => true,
        ]);
        $campaign = Campaign::query()->create([
            'campaign_code' => 'CONFIG-'.Str::upper(Str::random(12)),
            'name' => 'Campaign Configuration Test',
            'campaign_type' => 'preventive',
            'disease_id' => $disease->disease_id,
            'starts_on' => today(),
            'ends_on' => today()->addWeek(),
            'status_value_id' => $this->masterDataStatus('draft')->id,
            'created_by_user_id' => $manager->id,
        ]);
        $intervention = Intervention::query()->create([
            'name' => 'Campaign Configuration Intervention',
            'slug' => 'campaign-config-intervention-'.Str::lower(Str::random(12)),
            'is_active' => true,
        ]);
        [$ward, $township, $district, $state] = $this->createWardLocation();
        $this->actingAs($manager)->withSession(['active_role_id' => $managerRole->getKey()]);

        $detailsRoute = $this->roleRoute('role.campaigns.show', $roleSlug, [
            'campaign' => $campaign->getKey(),
        ]);
        $this->get($detailsRoute)
            ->assertOk()
            ->assertSee('Intervention Configuration')
            ->assertSee('Campaign Ward Configuration')
            ->assertSee('Add Intervention')
            ->assertSee('Add Ward')
            ->assertSee('No interventions configured')
            ->assertSee('No campaign wards assigned')
            ->assertSee($township->name);

        $this->getJson(route('address-locations.wards', ['township' => $township->id]))
            ->assertOk()
            ->assertJsonFragment([
                'id' => $ward->id,
                'name' => $ward->name,
            ]);

        $interventionStoreRoute = $this->roleRoute(
            'role.campaigns.interventions.store',
            $roleSlug,
            ['campaign' => $campaign->getKey()]
        );
        $interventionData = [
            'intervention_id' => $intervention->intervention_id,
            'assessment_required' => '1',
            'resource_required' => '1',
            'recording_mode' => 'aggregate',
            'protocol_reference' => 'MM-CAMPAIGN-PROTOCOL',
            'protocol_version' => '1.0',
            'is_active' => '1',
        ];
        $this->post($interventionStoreRoute, $interventionData)->assertRedirect($detailsRoute);
        $configuration = CampaignIntervention::query()
            ->where('campaign_id', $campaign->campaign_id)
            ->where('intervention_id', $intervention->intervention_id)
            ->firstOrFail();
        $this->assertTrue($configuration->assessment_required);
        $this->assertTrue($configuration->resource_required);
        $this->assertSame('aggregate', $configuration->recording_mode);
        $this->assertSame('draft', $campaign->fresh()->status->key);

        $this->post($interventionStoreRoute, $interventionData)
            ->assertSessionHasErrors('intervention_id');

        $interventionUpdateRoute = $this->roleRoute(
            'role.campaigns.interventions.update',
            $roleSlug,
            [
                'campaign' => $campaign->getKey(),
                'campaignIntervention' => $configuration->campaign_intervention_id,
            ]
        );
        $this->patch($interventionUpdateRoute, [
            'assessment_required' => '0',
            'resource_required' => '1',
            'recording_mode' => 'individual',
            'protocol_reference' => 'UPDATED-PROTOCOL',
            'protocol_version' => '2.0',
            'is_active' => '1',
        ])->assertRedirect($detailsRoute);
        $this->assertSame('individual', $configuration->fresh()->recording_mode);
        $this->assertFalse($configuration->fresh()->assessment_required);

        $wardStoreRoute = $this->roleRoute(
            'role.campaigns.wards.store',
            $roleSlug,
            ['campaign' => $campaign->getKey()]
        );
        $wardData = [
            'township_id' => $township->id,
            'ward_id' => $ward->id,
        ];
        $this->post($wardStoreRoute, $wardData)->assertRedirect($detailsRoute);
        $campaignWard = CampaignWard::query()
            ->where('campaign_id', $campaign->campaign_id)
            ->where('ward_id', $ward->id)
            ->firstOrFail();
        $this->post($wardStoreRoute, $wardData)->assertSessionHasErrors('ward_id');

        $this->get($detailsRoute)
            ->assertOk()
            ->assertSee($intervention->name)
            ->assertSee('Assessment required')
            ->assertSee('UPDATED-PROTOCOL')
            ->assertSee($ward->name)
            ->assertSee($township->name)
            ->assertSee($district->name)
            ->assertSee($state->name);

        $otherCampaign = Campaign::query()->create([
            'campaign_code' => 'OTHER-'.Str::upper(Str::random(12)),
            'name' => 'Other Campaign',
            'campaign_type' => 'preventive',
            'disease_id' => $disease->disease_id,
            'starts_on' => today(),
            'ends_on' => today()->addWeek(),
            'status_value_id' => $this->masterDataStatus('draft')->id,
            'created_by_user_id' => $manager->id,
        ]);
        $this->patch($this->roleRoute(
            'role.campaigns.interventions.update',
            $roleSlug,
            [
                'campaign' => $otherCampaign->getKey(),
                'campaignIntervention' => $configuration->campaign_intervention_id,
            ]
        ), [
            'assessment_required' => '0',
            'resource_required' => '1',
            'recording_mode' => 'individual',
            'protocol_reference' => 'TAMPERED',
            'protocol_version' => '2.0',
            'is_active' => '1',
        ])->assertNotFound();
        $this->delete($this->roleRoute(
            'role.campaigns.wards.destroy',
            $roleSlug,
            [
                'campaign' => $otherCampaign->getKey(),
                'campaignWard' => $campaignWard->campaign_ward_id,
            ]
        ))->assertNotFound();
        $this->assertSame('individual', $configuration->fresh()->recording_mode);
        $this->assertDatabaseHas('campaign_wards', [
            'campaign_id' => $campaign->campaign_id,
            'ward_id' => $ward->id,
        ]);

        $this->delete($this->roleRoute(
            'role.campaigns.interventions.destroy',
            $roleSlug,
            [
                'campaign' => $campaign->getKey(),
                'campaignIntervention' => $configuration->campaign_intervention_id,
            ]
        ))->assertRedirect($detailsRoute);
        $this->delete($this->roleRoute(
            'role.campaigns.wards.destroy',
            $roleSlug,
            [
                'campaign' => $campaign->getKey(),
                'campaignWard' => $campaignWard->campaign_ward_id,
            ]
        ))->assertRedirect($detailsRoute);
        $this->assertSame('draft', $campaign->fresh()->status->key);

        $lockedIntervention = Intervention::query()->create([
            'name' => 'Locked Campaign Intervention',
            'slug' => 'locked-campaign-intervention-'.Str::lower(Str::random(12)),
            'is_active' => true,
        ]);
        CampaignPlanApproval::query()->create([
            'campaign_id' => $campaign->campaign_id,
            'plan_version' => 1,
            'status_value_id' => $this->masterDataStatus('approved')->id,
        ]);
        $this->get($detailsRoute)
            ->assertOk()
            ->assertDontSee('Add Intervention')
            ->assertSee('locked after a Plan has been approved');
        $this->post($interventionStoreRoute, array_merge($interventionData, [
            'intervention_id' => $lockedIntervention->intervention_id,
        ]))->assertSessionHasErrors('intervention_id');
        $this->assertDatabaseMissing('campaign_interventions', [
            'campaign_id' => $campaign->campaign_id,
            'intervention_id' => $lockedIntervention->intervention_id,
        ]);

        $campaign->update(['status_value_id' => $this->masterDataStatus('active')->id]);
        $this->get($detailsRoute)
            ->assertOk()
            ->assertDontSee('Add Intervention')
            ->assertDontSee('Add Ward');
        $this->post($interventionStoreRoute, $interventionData)
            ->assertSessionHasErrors('campaign');
        $this->post($wardStoreRoute, $wardData)
            ->assertSessionHasErrors('campaign');
        $this->assertSame('active', $campaign->fresh()->status->key);
        $this->assertDatabaseMissing('campaign_interventions', [
            'campaign_id' => $campaign->campaign_id,
            'intervention_id' => $intervention->intervention_id,
        ]);
        $this->assertDatabaseMissing('campaign_wards', [
            'campaign_id' => $campaign->campaign_id,
            'ward_id' => $ward->id,
        ]);
    }

    public function test_manager_can_assign_reassign_and_end_campaign_health_workers_with_routine_suggestions(): void
    {
        $this->seed([MasterDataCategorySeeder::class, MasterDataItemSeeder::class]);
        [$manager, $managerRole] = $this->campaignManager();
        $roleSlug = AdminDashboardAccess::slugFor($managerRole);
        $disease = Disease::query()->create([
            'name' => 'Campaign Assignment Disease',
            'slug' => 'campaign-assignment-'.Str::lower(Str::random(12)),
            'is_active' => true,
        ]);
        $campaign = Campaign::query()->create([
            'campaign_code' => 'ASSIGN-'.Str::upper(Str::random(12)),
            'name' => 'Campaign Assignment Test',
            'campaign_type' => 'preventive',
            'disease_id' => $disease->disease_id,
            'starts_on' => today(),
            'ends_on' => today()->addWeek(),
            'status_value_id' => $this->masterDataStatus('draft')->id,
            'created_by_user_id' => $manager->id,
        ]);
        [$ward] = $this->createWardLocation();
        $campaignWard = CampaignWard::query()->create([
            'campaign_id' => $campaign->campaign_id,
            'ward_id' => $ward->id,
        ]);
        $healthWorkerRole = Role::query()->firstOrCreate([
            'name' => 'Health Worker',
            'guard_name' => 'web',
        ]);
        $routineWorker = User::factory()->create(['is_active' => true]);
        $routineWorker->assignRole($healthWorkerRole);
        $replacementWorker = User::factory()->create(['is_active' => true]);
        $replacementWorker->assignRole($healthWorkerRole);
        HealthWorkerAssignment::query()->create([
            'health_worker_id' => $routineWorker->id,
            'ward_id' => $ward->id,
            'assigned_by_user_id' => $manager->id,
            'assigned_at' => today(),
            'is_active' => true,
        ]);
        $detailsRoute = $this->roleRoute('role.campaigns.show', $roleSlug, [
            'campaign' => $campaign->campaign_id,
        ]);
        $this->actingAs($manager)->withSession(['active_role_id' => $managerRole->getKey()]);

        $this->get($detailsRoute)
            ->assertOk()
            ->assertSee('Assign Health Worker')
            ->assertSee($ward->name)
            ->assertSee($routineWorker->name)
            ->assertSee($replacementWorker->name);
        $this->assertDatabaseMissing('campaign_assignments', [
            'campaign_ward_id' => $campaignWard->campaign_ward_id,
        ]);

        $assignmentRoute = $this->roleRoute('role.campaigns.assignments.store', $roleSlug, [
            'campaign' => $campaign->campaign_id,
        ]);
        $firstAssignmentAt = now()->subMinute()->toDateTimeString();
        $this->post($assignmentRoute, [
            'campaign_ward_id' => $campaignWard->campaign_ward_id,
            'health_worker_id' => $routineWorker->id,
            'assigned_at' => $firstAssignmentAt,
        ])->assertSessionHasErrors('confirm_assignment');
        $this->assertDatabaseMissing('campaign_assignments', [
            'campaign_ward_id' => $campaignWard->campaign_ward_id,
        ]);

        $this->post($assignmentRoute, [
            'campaign_ward_id' => $campaignWard->campaign_ward_id,
            'health_worker_id' => $routineWorker->id,
            'assigned_at' => $firstAssignmentAt,
            'confirm_assignment' => '1',
        ])->assertRedirect($detailsRoute);
        $firstAssignment = CampaignAssignment::query()
            ->where('campaign_ward_id', $campaignWard->campaign_ward_id)
            ->firstOrFail();
        $this->assertSame($routineWorker->id, $firstAssignment->health_worker_id);
        $this->assertNull($firstAssignment->ended_at);

        $this->post($assignmentRoute, [
            'campaign_ward_id' => $campaignWard->campaign_ward_id,
            'health_worker_id' => $replacementWorker->id,
            'assigned_at' => now()->toDateTimeString(),
            'ending_reason' => 'Replacement selected by Admin.',
            'confirm_assignment' => '1',
        ])->assertRedirect($detailsRoute);
        $firstAssignment->refresh();
        $replacementAssignment = CampaignAssignment::query()
            ->where('campaign_ward_id', $campaignWard->campaign_ward_id)
            ->where('health_worker_id', $replacementWorker->id)
            ->firstOrFail();
        $this->assertNotNull($firstAssignment->ended_at);
        $this->assertSame('Replacement selected by Admin.', $firstAssignment->ending_reason);
        $this->assertSame('inactive', $firstAssignment->status->key);
        $this->assertNull($replacementAssignment->ended_at);
        $this->assertSame(2, CampaignAssignment::query()
            ->where('campaign_ward_id', $campaignWard->campaign_ward_id)
            ->count());

        $this->post($this->roleRoute('role.campaigns.assignments.end', $roleSlug, [
            'campaign' => $campaign->campaign_id,
            'assignment' => $replacementAssignment->campaign_assignment_id,
        ]), [
            'ending_reason' => 'Campaign assignment completed.',
            'ended_at' => now()->addMinute()->toDateTimeString(),
            'confirm_ending' => '1',
        ])->assertRedirect($detailsRoute);

        $this->assertNotNull($replacementAssignment->fresh()->ended_at);
        $this->assertSame(2, CampaignAssignment::query()
            ->where('campaign_ward_id', $campaignWard->campaign_ward_id)
            ->count());
        $this->get($detailsRoute)
            ->assertOk()
            ->assertSee('Replacement selected by Admin.')
            ->assertSee('Campaign assignment completed.');
    }

    private function campaignManager(): array
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage master data',
            'guard_name' => 'web',
        ]);
        $role = Role::query()->create([
            'name' => 'Campaign Manager '.Str::random(10),
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return [$user, $role];
    }

    private function masterDataStatus(string $key): MasterDataItem
    {
        return MasterDataItem::query()
            ->where('key', $key)
            ->whereHas('category', fn ($category) => $category->where('key', 'status'))
            ->firstOrFail();
    }

    private function createWardLocation(): array
    {
        $suffix = Str::lower(Str::random(10));
        $country = Country::query()->create([
            'iso2' => Str::upper(Str::random(2)),
            'iso3' => Str::upper(Str::random(3)),
            'name' => 'Campaign Configuration Country '.$suffix,
        ]);
        $state = State::query()->create([
            'country_id' => $country->id,
            'source_id' => 'campaign-config-state-'.$suffix,
            'name' => 'Campaign Configuration State '.$suffix,
        ]);
        $district = District::query()->create([
            'state_id' => $state->id,
            'source_id' => 'campaign-config-district-'.$suffix,
            'name' => 'Campaign Configuration District '.$suffix,
        ]);
        $township = Township::query()->create([
            'district_id' => $district->id,
            'source_id' => 'campaign-config-township-'.$suffix,
            'name' => 'Campaign Configuration Township '.$suffix,
        ]);
        $ward = $township->wards()->create([
            'source_id' => 'campaign-config-ward-'.$suffix,
            'name' => 'Campaign Configuration Ward '.$suffix,
            'name_local' => 'Local '.$suffix,
        ]);

        return [$ward, $township, $district, $state];
    }
}
