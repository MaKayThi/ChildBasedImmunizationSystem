<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_registrations', function (Blueprint $table) {
            $table->id('registration_id');
            $table->foreignId('parent_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ward_id')->constrained('wards')->restrictOnDelete();
            $table->string('child_name', 150);
            $table->date('date_of_birth');
            $table->foreignId('sex_value_id')->nullable()->constrained('master_data_items')->nullOnDelete();
            $table->decimal('birth_weight', 5, 2)->nullable();
            $table->string('place_of_birth', 200)->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('correction_note')->nullable();
            $table->foreignId('child_id')->nullable()->unique()->constrained('children', 'child_id')->nullOnDelete();
            $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['ward_id', 'status']);
            $table->index(['parent_user_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_registrations');
    }
};
