<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vaccination_schedules')) {
            Schema::create('vaccination_schedules', function (Blueprint $table) {
                $table->id('schedule_id');
                $table->foreignId('child_id')->constrained('children', 'child_id')->cascadeOnDelete();
                $table->foreignId('vaccine_id')->constrained('vaccines', 'vaccine_id')->restrictOnDelete();
                $table->foreignId('guideline_id')->nullable()->constrained('immunization_guidelines', 'guideline_id')->nullOnDelete();
                $table->unsignedInteger('dose_number');
                $table->date('due_date')->nullable();
                $table->unsignedBigInteger('status_value_id')->nullable();
                $table->date('reminder_date')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->foreign('status_value_id')->references('id')->on('master_data_items')->nullOnDelete();
                $table->unique(['child_id', 'vaccine_id', 'dose_number']);
                $table->index(['child_id', 'due_date']);
                $table->index(['status_value_id', 'due_date']);
            });
        }

        if (! Schema::hasTable('vaccine_stock_batches')) {
            Schema::create('vaccine_stock_batches', function (Blueprint $table) {
                $table->id('batch_id');
                $table->foreignId('vaccine_id')->constrained('vaccines', 'vaccine_id')->restrictOnDelete();
                $table->string('batch_number', 100);
                $table->date('manufacture_date')->nullable();
                $table->date('expiry_date');
                $table->date('received_date')->nullable();
                $table->unsignedBigInteger('stock_status_value_id')->nullable();
                $table->timestamps();
                $table->foreign('stock_status_value_id')->references('id')->on('master_data_items')->nullOnDelete();
                $table->unique(['vaccine_id', 'batch_number']);
                $table->index(['vaccine_id', 'expiry_date']);
            });
        }

        if (! Schema::hasTable('vaccination_records')) {
            Schema::create('vaccination_records', function (Blueprint $table) {
                $table->id('record_id');
                $table->foreignId('child_id')->constrained('children', 'child_id')->cascadeOnDelete();
                $table->foreignId('vaccine_id')->constrained('vaccines', 'vaccine_id')->restrictOnDelete();
                $table->foreignId('schedule_id')->nullable()->constrained('vaccination_schedules', 'schedule_id')->nullOnDelete();
                $table->foreignId('session_id')->nullable()->constrained('vaccination_sessions', 'session_id')->nullOnDelete();
                $table->unsignedInteger('dose_number')->nullable();
                $table->foreignId('batch_id')->nullable()->constrained('vaccine_stock_batches', 'batch_id')->restrictOnDelete();
                $table->timestamp('administered_at');
                $table->foreignId('administered_by_user_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->index('schedule_id');
                $table->index(['child_id', 'administered_at']);
                $table->index(['vaccine_id', 'administered_at']);
                $table->index('session_id');
            });
        }

        if (! Schema::hasTable('follow_up_logs')) {
            Schema::create('follow_up_logs', function (Blueprint $table) {
                $table->id('follow_up_id');
                $table->foreignId('child_id')->constrained('children', 'child_id')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->restrictOnDelete();
                $table->date('follow_up_date');
                $table->unsignedBigInteger('follow_up_type_value_id')->nullable();
                $table->unsignedBigInteger('outcome_value_id')->nullable();
                $table->date('next_follow_up_date')->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->foreign('follow_up_type_value_id')->references('id')->on('master_data_items')->nullOnDelete();
                $table->foreign('outcome_value_id')->references('id')->on('master_data_items')->nullOnDelete();
                $table->index(['child_id', 'follow_up_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('follow_up_logs');
        Schema::dropIfExists('vaccination_records');
        Schema::dropIfExists('vaccine_stock_batches');
        Schema::dropIfExists('vaccination_schedules');
    }
};
