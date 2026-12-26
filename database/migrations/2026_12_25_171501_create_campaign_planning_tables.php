<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_assignments', function (Blueprint $table): void {
            $table->id('campaign_assignment_id');
            $table->unsignedBigInteger('campaign_ward_id');
            $table->unsignedBigInteger('health_worker_id');
            $table->unsignedInteger('assignment_version');
            $table->unsignedBigInteger('status_value_id');
            $table->unsignedBigInteger('assigned_by_user_id');
            $table->timestamp('assigned_at');
            $table->timestamp('ended_at')->nullable();
            $table->text('ending_reason')->nullable();
            $table->timestamps();

            $table->foreign('campaign_ward_id', 'camp_assign_ward_fk')
                ->references('campaign_ward_id')->on('campaign_wards')->restrictOnDelete();
            $table->foreign('health_worker_id', 'camp_assign_worker_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->foreign('status_value_id', 'camp_assign_status_fk')
                ->references('id')->on('master_data_items')->restrictOnDelete();
            $table->foreign('assigned_by_user_id', 'camp_assign_actor_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->unique(
                ['campaign_ward_id', 'health_worker_id', 'assignment_version'],
                'camp_assign_ward_worker_ver_uq'
            );
            $table->index(['health_worker_id', 'status_value_id'], 'camp_assign_worker_status_idx');
            $table->index(['campaign_ward_id', 'status_value_id'], 'camp_assign_ward_status_idx');
        });

        Schema::create('campaign_assessments', function (Blueprint $table): void {
            $table->id('campaign_assessment_id');
            $table->unsignedBigInteger('campaign_assignment_id');
            $table->unsignedInteger('revision');
            $table->unsignedBigInteger('status_value_id');
            $table->date('assessment_date');
            $table->string('assessment_method', 100)->nullable();
            $table->text('assessment_notes')->nullable();
            $table->unsignedBigInteger('submitted_by_user_id');
            $table->unsignedBigInteger('reviewed_by_user_id')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->unsignedBigInteger('supersedes_assessment_id')->nullable();
            $table->timestamps();

            $table->foreign('campaign_assignment_id', 'camp_assess_assignment_fk')
                ->references('campaign_assignment_id')->on('campaign_assignments')->restrictOnDelete();
            $table->foreign('status_value_id', 'camp_assess_status_fk')
                ->references('id')->on('master_data_items')->restrictOnDelete();
            $table->foreign('submitted_by_user_id', 'camp_assess_submitter_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->foreign('reviewed_by_user_id', 'camp_assess_reviewer_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->unique(
                ['campaign_assignment_id', 'revision'],
                'camp_assess_assignment_revision_uq'
            );
            $table->unique(
                ['campaign_assignment_id', 'campaign_assessment_id'],
                'camp_assess_assignment_id_uq'
            );
            $table->foreign(
                ['campaign_assignment_id', 'supersedes_assessment_id'],
                'camp_assess_same_assignment_fk'
            )->references(
                ['campaign_assignment_id', 'campaign_assessment_id']
            )->on('campaign_assessments')->restrictOnDelete();
            $table->index(['status_value_id', 'submitted_at'], 'camp_assess_status_submitted_idx');
        });

        Schema::create('campaign_assessment_interventions', function (Blueprint $table): void {
            $table->id('campaign_assessment_intervention_id');
            $table->unsignedBigInteger('campaign_assessment_id');
            $table->unsignedBigInteger('campaign_intervention_id');
            $table->unsignedInteger('estimated_target_count');
            $table->text('findings')->nullable();
            $table->text('risk_details')->nullable();
            $table->timestamps();

            $table->foreign('campaign_assessment_id', 'camp_assess_int_assess_fk')
                ->references('campaign_assessment_id')->on('campaign_assessments')->restrictOnDelete();
            $table->foreign('campaign_intervention_id', 'camp_assess_int_int_fk')
                ->references('campaign_intervention_id')->on('campaign_interventions')->restrictOnDelete();
            $table->unique(
                ['campaign_assessment_id', 'campaign_intervention_id'],
                'camp_assess_int_scope_uq'
            );
            $table->unique(
                ['campaign_intervention_id', 'campaign_assessment_intervention_id'],
                'camp_assess_int_id_scope_uq'
            );
        });

        Schema::create('campaign_assessment_waivers', function (Blueprint $table): void {
            $table->id('campaign_assessment_waiver_id');
            $table->unsignedBigInteger('campaign_ward_id');
            $table->unsignedBigInteger('campaign_intervention_id');
            $table->enum('decision', ['waive', 'revoke']);
            $table->text('reason');
            $table->unsignedBigInteger('recorded_by_user_id');
            $table->timestamp('recorded_at');
            $table->unsignedBigInteger('supersedes_waiver_id')->nullable();
            $table->timestamps();

            $table->foreign('campaign_ward_id', 'camp_waiver_ward_fk')
                ->references('campaign_ward_id')->on('campaign_wards')->restrictOnDelete();
            $table->foreign('campaign_intervention_id', 'camp_waiver_int_fk')
                ->references('campaign_intervention_id')->on('campaign_interventions')->restrictOnDelete();
            $table->foreign('recorded_by_user_id', 'camp_waiver_actor_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->unique(
                ['campaign_ward_id', 'campaign_intervention_id', 'campaign_assessment_waiver_id'],
                'camp_waiver_scope_id_uq'
            );
            $table->foreign(
                ['campaign_ward_id', 'campaign_intervention_id', 'supersedes_waiver_id'],
                'camp_waiver_same_scope_fk'
            )->references(
                ['campaign_ward_id', 'campaign_intervention_id', 'campaign_assessment_waiver_id']
            )->on('campaign_assessment_waivers')->restrictOnDelete();
            $table->index(
                ['campaign_ward_id', 'campaign_intervention_id', 'recorded_at'],
                'camp_waiver_scope_time_idx'
            );
        });

        Schema::create('campaign_plan_approvals', function (Blueprint $table): void {
            $table->id('campaign_plan_approval_id');
            $table->unsignedBigInteger('campaign_id');
            $table->unsignedInteger('plan_version');
            $table->unsignedBigInteger('status_value_id');
            $table->text('plan_notes')->nullable();
            $table->unsignedBigInteger('submitted_by_user_id')->nullable();
            $table->unsignedBigInteger('reviewed_by_user_id')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->unsignedBigInteger('supersedes_plan_approval_id')->nullable();
            $table->timestamps();

            $table->foreign('campaign_id', 'camp_plan_campaign_fk')
                ->references('campaign_id')->on('campaigns')->restrictOnDelete();
            $table->foreign('status_value_id', 'camp_plan_status_fk')
                ->references('id')->on('master_data_items')->restrictOnDelete();
            $table->foreign('submitted_by_user_id', 'camp_plan_submitter_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->foreign('reviewed_by_user_id', 'camp_plan_reviewer_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->unique(['campaign_id', 'plan_version'], 'camp_plan_campaign_version_uq');
            $table->unique(
                ['campaign_id', 'campaign_plan_approval_id'],
                'camp_plan_campaign_id_uq'
            );
            $table->foreign(
                ['campaign_id', 'supersedes_plan_approval_id'],
                'camp_plan_same_campaign_fk'
            )->references(
                ['campaign_id', 'campaign_plan_approval_id']
            )->on('campaign_plan_approvals')->restrictOnDelete();
            $table->index(['campaign_id', 'status_value_id'], 'camp_plan_campaign_status_idx');
        });

        Schema::create('campaign_targets', function (Blueprint $table): void {
            $table->id('campaign_target_id');
            $table->unsignedBigInteger('campaign_plan_approval_id');
            $table->unsignedBigInteger('campaign_ward_id');
            $table->unsignedBigInteger('campaign_intervention_id');
            $table->unsignedInteger('target_count');
            $table->unsignedBigInteger('source_assessment_intervention_id')->nullable();
            $table->unsignedBigInteger('source_waiver_id')->nullable();
            $table->text('adjustment_reason')->nullable();
            $table->unsignedBigInteger('created_by_user_id');
            $table->unsignedBigInteger('supersedes_target_id')->nullable();
            $table->timestamps();

            $table->foreign('campaign_plan_approval_id', 'camp_target_plan_fk')
                ->references('campaign_plan_approval_id')->on('campaign_plan_approvals')->restrictOnDelete();
            $table->foreign('campaign_ward_id', 'camp_target_ward_fk')
                ->references('campaign_ward_id')->on('campaign_wards')->restrictOnDelete();
            $table->foreign('campaign_intervention_id', 'camp_target_int_fk')
                ->references('campaign_intervention_id')->on('campaign_interventions')->restrictOnDelete();
            $table->foreign(
                'source_assessment_intervention_id',
                'camp_target_assess_int_fk'
            )->references(
                'campaign_assessment_intervention_id'
            )->on('campaign_assessment_interventions')->restrictOnDelete();
            $table->foreign('source_waiver_id', 'camp_target_waiver_fk')
                ->references('campaign_assessment_waiver_id')->on('campaign_assessment_waivers')->restrictOnDelete();
            $table->foreign('created_by_user_id', 'camp_target_creator_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->foreign('supersedes_target_id', 'camp_target_supersedes_fk')
                ->references('campaign_target_id')->on('campaign_targets')->restrictOnDelete();
            $table->unique(
                ['campaign_plan_approval_id', 'campaign_ward_id', 'campaign_intervention_id'],
                'camp_target_plan_scope_uq'
            );
            $table->index(
                ['campaign_ward_id', 'campaign_intervention_id'],
                'camp_target_scope_idx'
            );
        });

        DB::statement(
            'ALTER TABLE campaign_targets
             ADD CONSTRAINT camp_target_one_source_ck
             CHECK (
                 (source_assessment_intervention_id IS NOT NULL AND source_waiver_id IS NULL)
                 OR (source_assessment_intervention_id IS NULL AND source_waiver_id IS NOT NULL)
             )'
        );

        Schema::create('campaign_resource_allocations', function (Blueprint $table): void {
            $table->id('campaign_resource_allocation_id');
            $table->unsignedBigInteger('campaign_ward_id');
            $table->unsignedBigInteger('campaign_intervention_id');
            $table->unsignedBigInteger('campaign_resource_id');
            $table->unsignedBigInteger('campaign_target_id');
            $table->unsignedInteger('allocation_version');
            $table->unsignedBigInteger('status_value_id');
            $table->unsignedInteger('planned_quantity');
            $table->unsignedInteger('approved_quantity')->nullable();
            $table->unsignedInteger('required_before_start_quantity')->default(0);
            $table->unsignedBigInteger('submitted_by_user_id')->nullable();
            $table->unsignedBigInteger('reviewed_by_user_id')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->text('revision_reason')->nullable();
            $table->unsignedBigInteger('supersedes_allocation_id')->nullable();
            $table->timestamps();

            $table->foreign('campaign_ward_id', 'camp_alloc_ward_fk')
                ->references('campaign_ward_id')->on('campaign_wards')->restrictOnDelete();
            $table->foreign('campaign_intervention_id', 'camp_alloc_int_fk')
                ->references('campaign_intervention_id')->on('campaign_interventions')->restrictOnDelete();
            $table->foreign('campaign_resource_id', 'camp_alloc_resource_fk')
                ->references('campaign_resource_id')->on('campaign_resources')->restrictOnDelete();
            $table->foreign('campaign_target_id', 'camp_alloc_target_fk')
                ->references('campaign_target_id')->on('campaign_targets')->restrictOnDelete();
            $table->foreign('status_value_id', 'camp_alloc_status_fk')
                ->references('id')->on('master_data_items')->restrictOnDelete();
            $table->foreign('submitted_by_user_id', 'camp_alloc_submitter_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->foreign('reviewed_by_user_id', 'camp_alloc_reviewer_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->foreign('supersedes_allocation_id', 'camp_alloc_supersedes_fk')
                ->references('campaign_resource_allocation_id')->on('campaign_resource_allocations')->restrictOnDelete();
            $table->unique(
                [
                    'campaign_ward_id',
                    'campaign_intervention_id',
                    'campaign_resource_id',
                    'allocation_version',
                ],
                'camp_alloc_scope_resource_ver_uq'
            );
            $table->index(
                ['campaign_ward_id', 'campaign_intervention_id', 'status_value_id'],
                'camp_alloc_scope_status_idx'
            );
        });

        DB::statement(
            'ALTER TABLE campaign_resource_allocations
             ADD CONSTRAINT camp_alloc_start_qty_ck
             CHECK (
                 approved_quantity IS NULL
                 OR required_before_start_quantity <= approved_quantity
             )'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_resource_allocations');
        Schema::dropIfExists('campaign_targets');
        Schema::dropIfExists('campaign_plan_approvals');
        Schema::dropIfExists('campaign_assessment_waivers');
        Schema::dropIfExists('campaign_assessment_interventions');
        Schema::dropIfExists('campaign_assessments');
        Schema::dropIfExists('campaign_assignments');
    }
};
