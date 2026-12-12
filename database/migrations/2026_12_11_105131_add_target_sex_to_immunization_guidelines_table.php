<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('immunization_guidelines', function (Blueprint $table) {
            $table->string('target_sex', 10)
                ->nullable()
                ->after('minimum_interval_months');
        });
    }

    public function down(): void
    {
        Schema::table('immunization_guidelines', function (Blueprint $table) {
            $table->dropColumn('target_sex');
        });
    }
};
