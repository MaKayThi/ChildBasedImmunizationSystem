<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guardians', function (Blueprint $table): void {
            $table->string('full_name', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->foreignId('ward_id')->nullable()->constrained('wards')->restrictOnDelete();
            $table->string('address_detail')->nullable();
        });

        Schema::table('children', function (Blueprint $table): void {
            $table->string('household_id', 100)->nullable();
            $table->foreignId('registered_by_user_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('children', function (Blueprint $table): void {
            $table->dropForeign(['registered_by_user_id']);
            $table->dropColumn(['household_id', 'registered_by_user_id']);
        });

        Schema::table('guardians', function (Blueprint $table): void {
            $table->dropForeign(['ward_id']);
            $table->dropColumn(['full_name', 'phone', 'email', 'ward_id', 'address_detail']);
        });
    }
};
