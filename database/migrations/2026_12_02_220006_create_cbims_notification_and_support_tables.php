<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->id('notification_id');
                $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
                $table->foreignId('guardian_id')->nullable()->constrained('guardians', 'guardian_id')->cascadeOnDelete();
                $table->foreignId('template_id')->nullable()->constrained('message_templates', 'template_id')->nullOnDelete();
                $table->foreignId('session_id')->nullable()->constrained('vaccination_sessions', 'session_id')->nullOnDelete();
                $table->unsignedBigInteger('type_value_id')->nullable();
                $table->unsignedBigInteger('channel_value_id')->nullable();
                $table->unsignedBigInteger('status_value_id')->nullable();
                $table->string('title_snapshot', 255)->nullable();
                $table->text('message_snapshot')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->foreign('type_value_id')->references('id')->on('master_data_items')->nullOnDelete();
                $table->foreign('channel_value_id')->references('id')->on('master_data_items')->nullOnDelete();
                $table->foreign('status_value_id')->references('id')->on('master_data_items')->nullOnDelete();
                $table->index('user_id');
                $table->index('guardian_id');
                $table->index('session_id');
                $table->index('status_value_id');
            });
        }

        if (! Schema::hasTable('health_education_articles')) {
            Schema::create('health_education_articles', function (Blueprint $table) {
                $table->id('article_id');
                $table->foreignId('author_user_id')->constrained('users')->restrictOnDelete();
                $table->unsignedBigInteger('category_value_id')->nullable();
                $table->string('title', 255);
                $table->text('body')->nullable();
                $table->unsignedBigInteger('status_value_id')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
                $table->foreign('category_value_id')->references('id')->on('master_data_items')->nullOnDelete();
                $table->foreign('status_value_id')->references('id')->on('master_data_items')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id('activity_log_id');
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('action', 100)->nullable();
                $table->string('entity_type', 100)->nullable();
                $table->unsignedBigInteger('entity_id')->nullable();
                $table->text('old_values')->nullable();
                $table->text('new_values')->nullable();
                $table->string('ip_address', 50)->nullable();
                $table->timestamp('created_at')->nullable();
                $table->index(['entity_type', 'entity_id']);
                $table->index('user_id');
                $table->index('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('health_education_articles');
        Schema::dropIfExists('notifications');
    }
};
