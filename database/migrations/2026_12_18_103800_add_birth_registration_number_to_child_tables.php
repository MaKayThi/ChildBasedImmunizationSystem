<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('child_registrations') && ! Schema::hasColumn('child_registrations', 'birth_registration_number')) {
            Schema::table('child_registrations', function (Blueprint $table): void {
                $table->string('birth_registration_number', 100)->nullable();
            });
        }

        if (Schema::hasTable('children') && ! Schema::hasColumn('children', 'birth_registration_number')) {
            Schema::table('children', function (Blueprint $table): void {
                $table->string('birth_registration_number', 100)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('children') && Schema::hasColumn('children', 'birth_registration_number')) {
            Schema::table('children', function (Blueprint $table): void {
                $table->dropColumn('birth_registration_number');
            });
        }

        if (Schema::hasTable('child_registrations') && Schema::hasColumn('child_registrations', 'birth_registration_number')) {
            Schema::table('child_registrations', function (Blueprint $table): void {
                $table->dropColumn('birth_registration_number');
            });
        }
    }
};
