<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications') || Schema::hasColumn('notifications', 'read_at')) {
            return;
        }

        Schema::table('notifications', function (Blueprint $table): void {
            $table->timestamp('read_at')->nullable();
            $table->index(['user_id', 'read_at'], 'notifications_user_read_at_idx');
            $table->index(['guardian_id', 'read_at'], 'notifications_guardian_read_at_idx');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('notifications') || ! Schema::hasColumn('notifications', 'read_at')) {
            return;
        }

        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex('notifications_user_read_at_idx');
            $table->dropIndex('notifications_guardian_read_at_idx');
            $table->dropColumn('read_at');
        });
    }
};
