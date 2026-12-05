<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_worker_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('health_worker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ward_id')->constrained('wards')->restrictOnDelete();
            $table->foreignId('assigned_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('assigned_at');
            $table->date('ended_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['health_worker_id', 'ward_id']);
            $table->index(['health_worker_id', 'is_active']);
            $table->index(['ward_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_worker_assignments');
    }
};
