<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vaccine_stock_batches') && ! Schema::hasColumn('vaccine_stock_batches', 'minimum_stock_level')) {
            Schema::table('vaccine_stock_batches', function (Blueprint $table): void {
                $table->unsignedInteger('minimum_stock_level')->default(500);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vaccine_stock_batches') && Schema::hasColumn('vaccine_stock_batches', 'minimum_stock_level')) {
            Schema::table('vaccine_stock_batches', function (Blueprint $table): void {
                $table->dropColumn('minimum_stock_level');
            });
        }
    }
};
