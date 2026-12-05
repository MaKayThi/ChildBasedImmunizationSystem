<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vaccination_sessions') && ! Schema::hasColumn('vaccination_sessions', 'location')) {
            Schema::table('vaccination_sessions', function (Blueprint $table): void {
                $table->string('location', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vaccination_sessions') && Schema::hasColumn('vaccination_sessions', 'location')) {
            Schema::table('vaccination_sessions', function (Blueprint $table): void {
                $table->dropColumn('location');
            });
        }
    }
};
