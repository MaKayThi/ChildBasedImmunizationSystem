<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_addresses', function (Blueprint $table) {
            $table->id('address_id');

            $table->foreignId('user_id')
                ->constrained('users', 'id')
                ->cascadeOnDelete();

            $table->foreignId('ward_id')
                ->constrained('wards', 'id')
                ->restrictOnDelete();

            $table->string('address_detail')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->date('assigned_at');
            $table->date('ended_at')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['user_id', 'is_active']);
            $table->index(['ward_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_addresses');
    }
};