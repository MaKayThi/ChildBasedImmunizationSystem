<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('child_registrations', function (Blueprint $table): void {
            $table->foreignId('reported_vaccine_id')
                ->nullable()
                ->after('place_of_birth')
                ->constrained('vaccines', 'vaccine_id')
                ->nullOnDelete();
            $table->unsignedInteger('reported_dose_number')
                ->nullable()
                ->after('reported_vaccine_id');
        });
    }

    public function down(): void
    {
        Schema::table('child_registrations', function (Blueprint $table): void {
            $table->dropForeign(['reported_vaccine_id']);
            $table->dropColumn(['reported_vaccine_id', 'reported_dose_number']);
        });
    }
};
