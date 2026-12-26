<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diseases', function (Blueprint $table): void {
            $table->id('disease_id');
            $table->string('name', 150);
            $table->string('slug', 160)->unique('campaign_diseases_slug_uq');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index('is_active', 'campaign_diseases_active_idx');
        });

        Schema::create('interventions', function (Blueprint $table): void {
            $table->id('intervention_id');
            $table->string('name', 150);
            $table->string('slug', 160)->unique('campaign_interventions_slug_uq');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index('is_active', 'campaign_interventions_active_idx');
        });

        Schema::create('campaigns', function (Blueprint $table): void {
            $table->id('campaign_id');
            $table->string('name', 200);
            $table->enum('campaign_type', ['preventive', 'outbreak_response']);
            $table->unsignedBigInteger('disease_id');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedBigInteger('status_value_id');
            $table->unsignedBigInteger('created_by_user_id');
            $table->text('description')->nullable();
            $table->text('on_hold_reason')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->foreign('disease_id', 'campaigns_disease_fk')
                ->references('disease_id')->on('diseases')->restrictOnDelete();
            $table->foreign('status_value_id', 'campaigns_status_fk')
                ->references('id')->on('master_data_items')->restrictOnDelete();
            $table->foreign('created_by_user_id', 'campaigns_creator_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->index(['status_value_id', 'starts_on', 'ends_on'], 'campaigns_status_period_idx');
        });

        Schema::create('campaign_interventions', function (Blueprint $table): void {
            $table->id('campaign_intervention_id');
            $table->unsignedBigInteger('campaign_id');
            $table->unsignedBigInteger('intervention_id');
            $table->boolean('assessment_required')->default(false);
            $table->boolean('resource_required')->default(false);
            $table->enum('recording_mode', ['individual', 'aggregate', 'both']);
            $table->string('protocol_reference', 255)->nullable();
            $table->string('protocol_version', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('campaign_id', 'camp_int_campaign_fk')
                ->references('campaign_id')->on('campaigns')->restrictOnDelete();
            $table->foreign('intervention_id', 'camp_int_intervention_fk')
                ->references('intervention_id')->on('interventions')->restrictOnDelete();
            $table->unique(['campaign_id', 'intervention_id'], 'camp_int_campaign_type_uq');
            $table->index(['campaign_id', 'is_active'], 'camp_int_campaign_active_idx');
        });

        Schema::create('campaign_wards', function (Blueprint $table): void {
            $table->id('campaign_ward_id');
            $table->unsignedBigInteger('campaign_id');
            $table->unsignedBigInteger('ward_id');
            $table->timestamps();

            $table->foreign('campaign_id', 'camp_wards_campaign_fk')
                ->references('campaign_id')->on('campaigns')->restrictOnDelete();
            $table->foreign('ward_id', 'camp_wards_ward_fk')
                ->references('id')->on('wards')->restrictOnDelete();
            $table->unique(['campaign_id', 'ward_id'], 'camp_wards_campaign_ward_uq');
            $table->index('ward_id', 'camp_wards_ward_idx');
        });

        Schema::create('campaign_resources', function (Blueprint $table): void {
            $table->id('campaign_resource_id');
            $table->enum('resource_kind', ['vaccine', 'non_vaccine']);
            $table->string('name', 200);
            $table->string('unit', 50);
            $table->unsignedBigInteger('vaccine_id')->nullable()->unique('camp_resources_vaccine_uq');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('vaccine_id', 'camp_resources_vaccine_fk')
                ->references('vaccine_id')->on('vaccines')->restrictOnDelete();
            $table->index(['resource_kind', 'is_active'], 'camp_resources_kind_active_idx');
        });

        DB::statement(
            "ALTER TABLE campaign_resources
             ADD CONSTRAINT camp_resources_kind_ck
             CHECK (
                 (resource_kind = 'vaccine' AND vaccine_id IS NOT NULL)
                 OR (resource_kind = 'non_vaccine' AND vaccine_id IS NULL)
             )"
        );

        DB::statement(
            'ALTER TABLE campaigns
             ADD CONSTRAINT campaigns_period_ck
             CHECK (starts_on <= ends_on)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_resources');
        Schema::dropIfExists('campaign_wards');
        Schema::dropIfExists('campaign_interventions');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('interventions');
        Schema::dropIfExists('diseases');
    }
};
