<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('campaign_interventions')->where('recording_mode', 'both')->exists()) {
            throw new RuntimeException(
                'Resolve Campaign Interventions using the both recording mode before running this migration.'
            );
        }

        Schema::table('campaign_interventions', function (Blueprint $table): void {
            $table->enum('recording_mode', ['individual', 'aggregate'])->change();
        });
    }

    public function down(): void
    {
        Schema::table('campaign_interventions', function (Blueprint $table): void {
            $table->enum('recording_mode', ['individual', 'aggregate', 'both'])->change();
        });
    }
};
