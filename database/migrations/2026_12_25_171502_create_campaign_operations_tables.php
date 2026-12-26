<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_activities', function (Blueprint $table): void {
            $table->id('campaign_activity_id');
            $table->unsignedBigInteger('campaign_assignment_id');
            $table->unsignedBigInteger('campaign_intervention_id');
            $table->unsignedBigInteger('campaign_target_id');
            $table->unsignedBigInteger('status_value_id');
            $table->dateTime('activity_at');
            $table->text('activity_notes')->nullable();
            $table->unsignedBigInteger('recorded_by_user_id');
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedBigInteger('supersedes_activity_id')->nullable();
            $table->timestamps();

            $table->foreign('campaign_assignment_id', 'camp_activity_assignment_fk')
                ->references('campaign_assignment_id')->on('campaign_assignments')->restrictOnDelete();
            $table->foreign('campaign_intervention_id', 'camp_activity_int_fk')
                ->references('campaign_intervention_id')->on('campaign_interventions')->restrictOnDelete();
            $table->foreign('campaign_target_id', 'camp_activity_target_fk')
                ->references('campaign_target_id')->on('campaign_targets')->restrictOnDelete();
            $table->foreign('status_value_id', 'camp_activity_status_fk')
                ->references('id')->on('master_data_items')->restrictOnDelete();
            $table->foreign('recorded_by_user_id', 'camp_activity_actor_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->unique(
                ['campaign_assignment_id', 'campaign_activity_id'],
                'camp_activity_assignment_id_uq'
            );
            $table->foreign(
                ['campaign_assignment_id', 'supersedes_activity_id'],
                'camp_activity_same_assignment_fk'
            )->references(
                ['campaign_assignment_id', 'campaign_activity_id']
            )->on('campaign_activities')->restrictOnDelete();
            $table->index(['campaign_assignment_id', 'activity_at'], 'camp_activity_assignment_date_idx');
            $table->index(['campaign_target_id', 'activity_at'], 'camp_activity_target_date_idx');
        });

        Schema::create('campaign_individual_records', function (Blueprint $table): void {
            $table->id('campaign_individual_record_id');
            $table->unsignedBigInteger('campaign_activity_id');
            $table->dateTime('recorded_at');
            $table->string('outcome_key', 100);
            $table->string('participant_ref', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('campaign_activity_id', 'camp_individual_activity_fk')
                ->references('campaign_activity_id')->on('campaign_activities')->restrictOnDelete();
            $table->index(['campaign_activity_id', 'outcome_key'], 'camp_individual_activity_outcome_idx');
            $table->index('participant_ref', 'camp_individual_participant_idx');
        });

        Schema::create('campaign_aggregate_tallies', function (Blueprint $table): void {
            $table->id('campaign_aggregate_tally_id');
            $table->unsignedBigInteger('campaign_activity_id');
            $table->string('metric_key', 100);
            $table->string('category', 100)->default('');
            $table->string('unit', 50)->default('');
            $table->unsignedInteger('quantity');
            $table->dateTime('tallied_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('campaign_activity_id', 'camp_tally_activity_fk')
                ->references('campaign_activity_id')->on('campaign_activities')->restrictOnDelete();
            $table->unique(
                ['campaign_activity_id', 'metric_key', 'category', 'unit'],
                'camp_tally_activity_metric_uq'
            );
            $table->index(['campaign_activity_id', 'tallied_at'], 'camp_tally_activity_time_idx');
        });

        Schema::create('campaign_reports', function (Blueprint $table): void {
            $table->id('campaign_report_id');
            $table->unsignedBigInteger('campaign_assignment_id');
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedInteger('revision');
            $table->unsignedBigInteger('status_value_id');
            $table->text('report_summary')->nullable();
            $table->unsignedBigInteger('submitted_by_user_id')->nullable();
            $table->unsignedBigInteger('reviewed_by_user_id')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->unsignedBigInteger('supersedes_report_id')->nullable();
            $table->timestamps();

            $table->foreign('campaign_assignment_id', 'camp_report_assignment_fk')
                ->references('campaign_assignment_id')->on('campaign_assignments')->restrictOnDelete();
            $table->foreign('status_value_id', 'camp_report_status_fk')
                ->references('id')->on('master_data_items')->restrictOnDelete();
            $table->foreign('submitted_by_user_id', 'camp_report_submitter_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->foreign('reviewed_by_user_id', 'camp_report_reviewer_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->unique(
                [
                    'campaign_assignment_id',
                    'period_start',
                    'period_end',
                    'revision',
                ],
                'camp_report_assignment_period_rev_uq'
            );
            $table->unique(
                [
                    'campaign_assignment_id',
                    'period_start',
                    'period_end',
                    'campaign_report_id',
                ],
                'camp_report_assignment_period_id_uq'
            );
            $table->foreign(
                [
                    'campaign_assignment_id',
                    'period_start',
                    'period_end',
                    'supersedes_report_id',
                ],
                'camp_report_same_period_fk'
            )->references(
                [
                    'campaign_assignment_id',
                    'period_start',
                    'period_end',
                    'campaign_report_id',
                ]
            )->on('campaign_reports')->restrictOnDelete();
            $table->index(
                ['campaign_assignment_id', 'period_start', 'period_end', 'status_value_id'],
                'camp_report_assignment_status_idx'
            );
        });

        Schema::create('campaign_report_activities', function (Blueprint $table): void {
            $table->id('campaign_report_activity_id');
            $table->unsignedBigInteger('campaign_report_id');
            $table->unsignedBigInteger('campaign_activity_id');
            $table->timestamps();

            $table->foreign('campaign_report_id', 'camp_report_activity_report_fk')
                ->references('campaign_report_id')->on('campaign_reports')->restrictOnDelete();
            $table->foreign('campaign_activity_id', 'camp_report_activity_activity_fk')
                ->references('campaign_activity_id')->on('campaign_activities')->restrictOnDelete();
            $table->unique(
                ['campaign_report_id', 'campaign_activity_id'],
                'camp_report_activity_pair_uq'
            );
            $table->index('campaign_activity_id', 'camp_report_activity_activity_idx');
        });

        Schema::create('campaign_resource_movements', function (Blueprint $table): void {
            $table->id('campaign_resource_movement_id');
            $table->unsignedBigInteger('campaign_resource_allocation_id');
            $table->unsignedBigInteger('campaign_assignment_id')->nullable();
            $table->unsignedBigInteger('recorded_by_user_id');
            $table->unsignedBigInteger('vaccine_stock_transaction_id')->nullable()->unique(
                'camp_movement_stock_tx_uq'
            );
            $table->unsignedBigInteger('related_movement_id')->nullable();
            $table->unsignedBigInteger('batch_id')->nullable();
            $table->enum(
                'event_type',
                [
                    'dispatch',
                    'receipt',
                    'use',
                    'waste',
                    'return',
                    'return_receipt',
                    'adjustment',
                ]
            );
            $table->enum('stock_location', ['central', 'ward']);
            $table->integer('quantity_change');
            $table->string('idempotency_key', 100)->unique('camp_movement_idempotency_uq');
            $table->text('reason')->nullable();
            $table->timestamp('movement_at');
            $table->timestamps();

            $table->foreign('campaign_resource_allocation_id', 'camp_movement_allocation_fk')
                ->references('campaign_resource_allocation_id')
                ->on('campaign_resource_allocations')->restrictOnDelete();
            $table->foreign('campaign_assignment_id', 'camp_movement_assignment_fk')
                ->references('campaign_assignment_id')->on('campaign_assignments')->restrictOnDelete();
            $table->foreign('recorded_by_user_id', 'camp_movement_actor_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->foreign(
                'vaccine_stock_transaction_id',
                'camp_movement_stock_tx_fk'
            )->references(
                'transaction_id'
            )->on('vaccine_stock_transactions')->restrictOnDelete();
            $table->foreign('related_movement_id', 'camp_movement_related_fk')
                ->references('campaign_resource_movement_id')
                ->on('campaign_resource_movements')->restrictOnDelete();
            $table->foreign('batch_id', 'camp_movement_batch_fk')
                ->references('batch_id')->on('vaccine_stock_batches')->restrictOnDelete();
            $table->index(
                ['campaign_resource_allocation_id', 'event_type', 'movement_at'],
                'camp_movement_allocation_event_idx'
            );
            $table->index(['stock_location', 'batch_id'], 'camp_movement_location_batch_idx');
            $table->index('related_movement_id', 'camp_movement_related_idx');
        });

        DB::statement(
            "ALTER TABLE campaign_resource_movements
             ADD CONSTRAINT camp_movement_quantity_direction_ck
             CHECK (
                 quantity_change <> 0
                 AND (
                     (event_type = 'dispatch' AND stock_location = 'central' AND quantity_change < 0)
                     OR (event_type = 'receipt' AND stock_location = 'ward' AND quantity_change > 0)
                     OR (event_type IN ('use', 'waste', 'return') AND stock_location = 'ward' AND quantity_change < 0)
                     OR (event_type = 'return_receipt' AND stock_location = 'central' AND quantity_change > 0)
                     OR (event_type = 'adjustment')
                 )
             )"
        );

        DB::statement(
            'ALTER TABLE campaign_reports
             ADD CONSTRAINT camp_report_period_ck
             CHECK (period_start <= period_end)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_resource_movements');
        Schema::dropIfExists('campaign_report_activities');
        Schema::dropIfExists('campaign_reports');
        Schema::dropIfExists('campaign_aggregate_tallies');
        Schema::dropIfExists('campaign_individual_records');
        Schema::dropIfExists('campaign_activities');
    }
};
