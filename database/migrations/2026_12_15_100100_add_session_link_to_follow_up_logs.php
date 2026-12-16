<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('follow_up_logs') && ! Schema::hasColumn('follow_up_logs', 'session_id')) {
            Schema::table('follow_up_logs', function (Blueprint $table): void {
                $table->unsignedBigInteger('session_id')->nullable()->after('user_id');
                $table->foreign('session_id')
                    ->references('session_id')
                    ->on('vaccination_sessions')
                    ->nullOnDelete();
                $table->unique(
                    ['session_id', 'child_id'],
                    'follow_up_logs_session_child_unique'
                );
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('follow_up_logs') && Schema::hasColumn('follow_up_logs', 'session_id')) {
            Schema::table('follow_up_logs', function (Blueprint $table): void {
                $table->dropUnique('follow_up_logs_session_child_unique');
                $table->dropForeign(['session_id']);
                $table->dropColumn('session_id');
            });
        }
    }
};
