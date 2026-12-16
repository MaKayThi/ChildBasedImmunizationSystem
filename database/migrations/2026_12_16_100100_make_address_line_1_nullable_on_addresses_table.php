<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('addresses') || ! Schema::hasColumn('addresses', 'address_line_1')) {
            return;
        }

        Schema::table('addresses', function (Blueprint $table): void {
            $table->string('address_line_1')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('addresses') || ! Schema::hasColumn('addresses', 'address_line_1')) {
            return;
        }

        DB::table('addresses')->whereNull('address_line_1')->update(['address_line_1' => '']);

        Schema::table('addresses', function (Blueprint $table): void {
            $table->string('address_line_1')->nullable(false)->change();
        });
    }
};
