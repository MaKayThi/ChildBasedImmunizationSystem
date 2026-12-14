<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            Schema::hasTable('vaccination_records')
            && ! Schema::hasColumn('vaccination_records', 'batch_id')
        ) {
            Schema::table('vaccination_records', function (Blueprint $table) {
                $table->foreignId('batch_id')
                    ->nullable()
                    ->after('session_id')
                    ->constrained('vaccine_stock_batches', 'batch_id')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (
            Schema::hasTable('vaccination_records')
            && Schema::hasColumn('vaccination_records', 'batch_id')
        ) {
            Schema::table('vaccination_records', function (Blueprint $table) {
                $table->dropConstrainedForeignId('batch_id');
            });
        }
    }
};
