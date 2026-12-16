<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicateDose = DB::table('vaccination_records')
            ->select(['child_id', 'vaccine_id', 'dose_number'])
            ->whereNotNull('dose_number')
            ->groupBy(['child_id', 'vaccine_id', 'dose_number'])
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($duplicateDose) {
            throw new \RuntimeException(
                'Cannot enforce unique vaccination doses until duplicate records are reviewed.'
            );
        }

        Schema::table('vaccination_sessions', function (Blueprint $table): void {
            $table->string('session_type', 20)->default('catch_up');
            $table->unsignedInteger('milestone_age_months')->nullable();
        });

        Schema::table('vaccination_records', function (Blueprint $table): void {
            $table->unique(
                ['child_id', 'vaccine_id', 'dose_number'],
                'vaccination_records_child_vaccine_dose_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('vaccination_records', function (Blueprint $table): void {
            $table->dropUnique('vaccination_records_child_vaccine_dose_unique');
        });

        Schema::table('vaccination_sessions', function (Blueprint $table): void {
            $table->dropColumn(['session_type', 'milestone_age_months']);
        });
    }
};
