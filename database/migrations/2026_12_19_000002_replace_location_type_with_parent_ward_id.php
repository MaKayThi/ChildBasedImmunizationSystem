<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('wards', 'location_type')) {
            Schema::table('wards', function (Blueprint $table): void {
                $table->dropColumn('location_type');
            });
        }

        Schema::table('wards', function (Blueprint $table): void {
            $table->foreignId('parent_ward_id')
                ->nullable()
                ->constrained('wards')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('wards', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_ward_id');
            $table->string('location_type')->nullable();
        });
    }
};
