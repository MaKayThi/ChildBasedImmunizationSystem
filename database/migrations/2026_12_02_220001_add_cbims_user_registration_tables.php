<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'sex_value_id')) {
                $table->unsignedBigInteger('sex_value_id')->nullable();
            }
            if (! Schema::hasColumn('users', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable();
            }
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable();
            }
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if (! Schema::hasColumn('users', 'is_verified')) {
                $table->boolean('is_verified')->default(false);
            }
            if (! Schema::hasColumn('users', 'verified_at')) {
                $table->timestamp('verified_at')->nullable();
            }
        });

        if (! Schema::hasColumn('users', 'phone') || ! collect(Schema::getIndexes('users'))->contains(
            fn (array $index): bool => $index['unique'] && $index['columns'] === ['phone']
        )) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('phone');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (! collect(Schema::getForeignKeys('users'))->contains(
                fn (array $foreignKey): bool => $foreignKey['columns'] === ['sex_value_id']
            )) {
                $table->foreign('sex_value_id')->references('id')->on('master_data_items')->nullOnDelete();
            }
        });

        if (! Schema::hasTable('user_otp_verifications')) {
            Schema::create('user_otp_verifications', function (Blueprint $table) {
                $table->id('otp_id');
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('otp_code_hash', 255);
                $table->string('verification_type', 30);
                $table->string('destination', 150);
                $table->timestamp('expires_at');
                $table->timestamp('verified_at')->nullable();
                $table->unsignedInteger('attempts')->default(0);
                $table->boolean('is_used')->default(false);
                $table->timestamp('created_at')->nullable();
                $table->index(['user_id', 'verification_type']);
                $table->index('expires_at');
            });
        }

        if (! Schema::hasTable('guardians')) {
            Schema::create('guardians', function (Blueprint $table) {
                $table->id('guardian_id');
                $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
                $table->text('relationship_note')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('children')) {
            Schema::create('children', function (Blueprint $table) {
                $table->id('child_id');
                $table->foreignId('guardian_id')->constrained('guardians', 'guardian_id')->cascadeOnDelete();
                $table->string('full_name', 150);
                $table->date('date_of_birth');
                $table->unsignedBigInteger('sex_value_id')->nullable();
                $table->decimal('birth_weight', 5, 2)->nullable();
                $table->string('place_of_birth', 200)->nullable();
                $table->timestamps();
                $table->foreign('sex_value_id')->references('id')->on('master_data_items')->nullOnDelete();
                $table->index('guardian_id');
                $table->index(['full_name', 'date_of_birth']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('children');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('user_otp_verifications');

        Schema::table('users', function (Blueprint $table) {
            if (collect(Schema::getForeignKeys('users'))->contains(
                fn (array $foreignKey): bool => $foreignKey['columns'] === ['sex_value_id']
            )) {
                $table->dropForeign(['sex_value_id']);
            }
            if (collect(Schema::getIndexes('users'))->contains(
                fn (array $index): bool => $index['unique'] && $index['columns'] === ['phone']
            )) {
                $table->dropUnique(['phone']);
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $columns = array_values(array_filter([
                'sex_value_id',
                'date_of_birth',
                'phone',
                'is_active',
                'is_verified',
                'verified_at',
            ], fn (string $column): bool => Schema::hasColumn('users', $column)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
