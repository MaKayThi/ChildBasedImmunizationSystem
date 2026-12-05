<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vaccines')) {
            Schema::create('vaccines', function (Blueprint $table) {
                $table->id('vaccine_id');
                $table->string('vaccine_name', 150)->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('immunization_guidelines')) {
            Schema::create('immunization_guidelines', function (Blueprint $table) {
                $table->id('guideline_id');
                $table->foreignId('vaccine_id')->constrained('vaccines', 'vaccine_id')->cascadeOnDelete();
                $table->string('guideline_name', 150);
                $table->string('version', 50)->nullable();
                $table->unsignedInteger('dose_number');
                $table->unsignedInteger('recommended_age_days')->nullable();
                $table->unsignedInteger('minimum_age_days')->nullable();
                $table->unsignedInteger('minimum_interval_days')->nullable();
                $table->date('effective_from')->nullable();
                $table->date('effective_until')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['vaccine_id', 'dose_number', 'version'], 'guideline_vaccine_dose_version_unique');
                $table->index(['vaccine_id', 'dose_number']);
            });
        }

        if (! Schema::hasTable('message_templates')) {
            Schema::create('message_templates', function (Blueprint $table) {
                $table->id('template_id');
                $table->string('template_code', 50)->nullable()->unique();
                $table->string('template_name', 150);
                $table->string('channel', 50)->nullable();
                $table->text('subject_template')->nullable();
                $table->text('body_template')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('message_templates');
        Schema::dropIfExists('immunization_guidelines');
        Schema::dropIfExists('vaccines');
    }
};
