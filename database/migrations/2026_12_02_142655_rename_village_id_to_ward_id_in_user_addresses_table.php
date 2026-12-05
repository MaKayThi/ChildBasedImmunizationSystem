<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('user_addresses', 'village_id')) {
            return;
        }

        Schema::table('user_addresses', function (Blueprint $table) {
            $table->renameColumn('village_id', 'ward_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('user_addresses', 'ward_id')) {
            return;
        }

        Schema::table('user_addresses', function (Blueprint $table) {
            $table->renameColumn('ward_id', 'village_id');
        });
    }
};
