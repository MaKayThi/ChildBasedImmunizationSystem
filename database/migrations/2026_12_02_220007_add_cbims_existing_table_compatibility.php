<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('roles') && ! Schema::hasColumn('roles', 'is_active')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('name');
            });
        }

        if (Schema::hasTable('media')) {
            Schema::table('media', function (Blueprint $table) {
                if (! Schema::hasColumn('media', 'file_name')) {
                    $table->string('file_name')->nullable();
                }
                if (! Schema::hasColumn('media', 'file_path')) {
                    $table->string('file_path', 500)->nullable();
                }
                if (! Schema::hasColumn('media', 'alt_text')) {
                    $table->string('alt_text')->nullable();
                }
                if (! Schema::hasColumn('media', 'uploaded_by_user_id')) {
                    $table->unsignedBigInteger('uploaded_by_user_id')->nullable();
                }
                if (! Schema::hasColumn('media', 'created_at')) {
                    $table->timestamp('created_at')->nullable();
                }
            });

            if (! collect(Schema::getForeignKeys('media'))->contains(
                fn (array $foreignKey): bool => $foreignKey['columns'] === ['uploaded_by_user_id']
            )) {
                Schema::table('media', function (Blueprint $table) {
                    $table->foreign('uploaded_by_user_id')->references('id')->on('users')->nullOnDelete();
                });
            }

            if (! collect(Schema::getIndexes('media'))->contains(
                fn (array $index): bool => $index['columns'] === ['uploaded_by_user_id']
            )) {
                Schema::table('media', function (Blueprint $table) {
                    $table->index('uploaded_by_user_id');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('media')) {
            if (collect(Schema::getForeignKeys('media'))->contains(
                fn (array $foreignKey): bool => $foreignKey['columns'] === ['uploaded_by_user_id']
            )) {
                Schema::table('media', function (Blueprint $table) {
                    $table->dropForeign(['uploaded_by_user_id']);
                });
            }

            Schema::table('media', function (Blueprint $table) {
                $columns = array_values(array_filter([
                    'file_name',
                    'file_path',
                    'alt_text',
                    'uploaded_by_user_id',
                    'created_at',
                ], fn (string $column): bool => Schema::hasColumn('media', $column)));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('roles') && Schema::hasColumn('roles', 'is_active')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
