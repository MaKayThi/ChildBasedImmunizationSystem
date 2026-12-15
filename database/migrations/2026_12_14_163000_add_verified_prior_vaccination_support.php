<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_registration_vaccinations', function (Blueprint $table): void {
            $table->id('registration_vaccination_id');
            $table->foreignId('registration_id')
                ->constrained('child_registrations', 'registration_id')
                ->cascadeOnDelete();
            $table->foreignId('vaccine_id')
                ->constrained('vaccines', 'vaccine_id')
                ->restrictOnDelete();
            $table->unsignedInteger('dose_number');
            $table->date('reported_administered_at')->nullable();
            $table->date('verified_administered_at')->nullable();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['registration_id', 'vaccine_id', 'dose_number'], 'child_registration_vaccination_unique');
        });

        DB::table('child_registrations')
            ->whereNotNull('reported_vaccine_id')
            ->whereNotNull('reported_dose_number')
            ->orderBy('registration_id')
            ->chunkById(500, function ($registrations): void {
                foreach ($registrations as $registration) {
                    DB::table('child_registration_vaccinations')->insertOrIgnore([
                        'registration_id' => $registration->registration_id,
                        'vaccine_id' => $registration->reported_vaccine_id,
                        'dose_number' => $registration->reported_dose_number,
                        'reported_administered_at' => null,
                        'created_at' => $registration->created_at,
                        'updated_at' => $registration->updated_at,
                    ]);
                }
            }, 'registration_id');

        Schema::table('vaccination_records', function (Blueprint $table): void {
            $table->dropForeign(['administered_by_user_id']);
        });

        Schema::table('vaccination_records', function (Blueprint $table): void {
            $table->foreignId('administered_by_user_id')->nullable()->change();
            $table->string('record_source', 50)->default('administered')->after('verified_by_user_id');
            $table->foreign('administered_by_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('vaccination_schedules', function (Blueprint $table): void {
            $table->boolean('requires_manual_review')->default(false)->after('due_date');
            $table->text('review_reason')->nullable()->after('requires_manual_review');
            $table->foreignId('manual_reviewed_by_user_id')->nullable()->after('review_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('manual_reviewed_at')->nullable()->after('manual_reviewed_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('vaccination_schedules', function (Blueprint $table): void {
            $table->dropForeign(['manual_reviewed_by_user_id']);
            $table->dropColumn([
                'requires_manual_review',
                'review_reason',
                'manual_reviewed_by_user_id',
                'manual_reviewed_at',
            ]);
        });

        DB::table('vaccination_records')
            ->where('record_source', 'parent_reported_verified')
            ->delete();

        Schema::table('vaccination_records', function (Blueprint $table): void {
            $table->dropForeign(['administered_by_user_id']);
            $table->dropColumn('record_source');
        });

        Schema::table('vaccination_records', function (Blueprint $table): void {
            $table->foreignId('administered_by_user_id')->nullable(false)->change();
            $table->foreign('administered_by_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::dropIfExists('child_registration_vaccinations');
    }
};
