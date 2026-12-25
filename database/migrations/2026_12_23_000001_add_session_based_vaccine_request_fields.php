<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vaccine_requests', function (Blueprint $table): void {
            $table->unsignedBigInteger('session_id')->nullable()->unique();
            $table->unsignedInteger('target_children_count')->nullable();
            $table->foreign('session_id')
                ->references('session_id')
                ->on('vaccination_sessions')
                ->restrictOnDelete();
        });

        Schema::table('vaccine_request_items', function (Blueprint $table): void {
            $table->unsignedInteger('children_requiring_count')->nullable();
            $table->unsignedInteger('required_doses')->nullable();
            $table->unsignedInteger('available_stock')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vaccine_request_items', function (Blueprint $table): void {
            $table->dropColumn([
                'children_requiring_count',
                'required_doses',
                'available_stock',
            ]);
        });

        Schema::table('vaccine_requests', function (Blueprint $table): void {
            $table->dropForeign(['session_id']);
            $table->dropUnique(['session_id']);
            $table->dropColumn(['session_id', 'target_children_count']);
        });
    }
};
