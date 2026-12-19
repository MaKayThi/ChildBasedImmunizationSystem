<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('addresses')) {
            return;
        }

        $columns = collect(['address_line_1', 'address_line_2'])
            ->filter(fn (string $column): bool => Schema::hasColumn('addresses', $column))
            ->values()
            ->all();

        if ($columns !== []) {
            Schema::table('addresses', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('addresses')) {
            return;
        }

        Schema::table('addresses', function (Blueprint $table): void {
            if (! Schema::hasColumn('addresses', 'address_line_1')) {
                $table->string('address_line_1')->nullable();
            }

            if (! Schema::hasColumn('addresses', 'address_line_2')) {
                $table->string('address_line_2')->nullable();
            }
        });
    }
};
