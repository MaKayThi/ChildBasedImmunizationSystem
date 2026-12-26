<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table): void {
            $table->string('campaign_code', 100)->after('name');
            $table->unique('campaign_code', 'campaigns_campaign_code_uq');
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table): void {
            $table->dropUnique('campaigns_campaign_code_uq');
            $table->dropColumn('campaign_code');
        });
    }
};
