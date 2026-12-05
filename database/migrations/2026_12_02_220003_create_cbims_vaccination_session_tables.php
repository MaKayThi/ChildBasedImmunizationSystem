<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vaccination_sessions')) {
            Schema::create('vaccination_sessions', function (Blueprint $table) {
                $table->id('session_id');
                $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
                $table->string('session_name', 150)->nullable();
                $table->date('session_date');
                $table->foreignId('village_id')->constrained('wards', 'id')->restrictOnDelete();
                $table->time('start_time')->nullable();
                $table->time('end_time')->nullable();
                $table->unsignedBigInteger('status_value_id')->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->foreign('status_value_id')->references('id')->on('master_data_items')->nullOnDelete();
                $table->index(['village_id', 'session_date']);
            });
        }

        if (! Schema::hasTable('session_vaccines')) {
            Schema::create('session_vaccines', function (Blueprint $table) {
                $table->id('session_vaccine_id');
                $table->foreignId('session_id')->constrained('vaccination_sessions', 'session_id')->cascadeOnDelete();
                $table->foreignId('vaccine_id')->constrained('vaccines', 'vaccine_id')->restrictOnDelete();
                $table->integer('planned_quantity')->default(0);
                $table->timestamp('created_at')->nullable();
                $table->unique(['session_id', 'vaccine_id']);
            });
        }

        if (! Schema::hasTable('session_children')) {
            Schema::create('session_children', function (Blueprint $table) {
                $table->id('session_child_id');
                $table->foreignId('session_id')->constrained('vaccination_sessions', 'session_id')->cascadeOnDelete();
                $table->foreignId('child_id')->constrained('children', 'child_id')->cascadeOnDelete();
                $table->unsignedBigInteger('attendance_status_value_id')->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->foreign('attendance_status_value_id')->references('id')->on('master_data_items')->nullOnDelete();
                $table->unique(['session_id', 'child_id']);
                $table->index('child_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('session_children');
        Schema::dropIfExists('session_vaccines');
        Schema::dropIfExists('vaccination_sessions');
    }
};
