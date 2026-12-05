<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vaccine_requests')) {
            Schema::create('vaccine_requests', function (Blueprint $table) {
                $table->id('request_id');
                $table->foreignId('village_id')->constrained('wards', 'id')->restrictOnDelete();
                $table->foreignId('requested_by_user_id')->constrained('users')->restrictOnDelete();
                $table->date('needed_by_date')->nullable();
                $table->unsignedBigInteger('status_value_id')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->foreign('status_value_id')->references('id')->on('master_data_items')->nullOnDelete();
                $table->index('status_value_id');
            });
        }

        if (! Schema::hasTable('vaccine_request_items')) {
            Schema::create('vaccine_request_items', function (Blueprint $table) {
                $table->id('request_item_id');
                $table->foreignId('request_id')->constrained('vaccine_requests', 'request_id')->cascadeOnDelete();
                $table->foreignId('vaccine_id')->constrained('vaccines', 'vaccine_id')->restrictOnDelete();
                $table->integer('requested_quantity');
                $table->integer('approved_quantity')->nullable();
                $table->text('notes')->nullable();
                $table->unique(['request_id', 'vaccine_id']);
            });
        }

        if (! Schema::hasTable('vaccine_stock')) {
            Schema::create('vaccine_stock', function (Blueprint $table) {
                $table->id('stock_id');
                $table->foreignId('batch_id')->unique()->constrained('vaccine_stock_batches', 'batch_id')->cascadeOnDelete();
                $table->integer('quantity_on_hand')->default(0);
                $table->timestamp('updated_at')->nullable();
            });
        }

        if (! Schema::hasTable('vaccine_stock_transactions')) {
            Schema::create('vaccine_stock_transactions', function (Blueprint $table) {
                $table->id('transaction_id');
                $table->foreignId('batch_id')->constrained('vaccine_stock_batches', 'batch_id')->cascadeOnDelete();
                $table->unsignedBigInteger('transaction_type_value_id');
                $table->integer('quantity_change');
                $table->string('reference_type', 100)->nullable();
                $table->unsignedInteger('reference_id')->nullable();
                $table->foreignId('performed_by_user_id')->constrained('users')->restrictOnDelete();
                $table->timestamp('transaction_date');
                $table->text('notes')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->foreign('transaction_type_value_id')->references('id')->on('master_data_items')->restrictOnDelete();
                $table->index(['batch_id', 'transaction_date']);
                $table->index(['reference_type', 'reference_id']);
                $table->index('performed_by_user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vaccine_stock_transactions');
        Schema::dropIfExists('vaccine_stock');
        Schema::dropIfExists('vaccine_request_items');
        Schema::dropIfExists('vaccine_requests');
    }
};
