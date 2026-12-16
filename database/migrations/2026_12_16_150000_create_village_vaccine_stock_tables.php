<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STOCK_TYPE_MARKER = 'Added by village vaccine stock migration.';

    public function up(): void
    {
        Schema::create('village_vaccine_stock', function (Blueprint $table): void {
            $table->id('village_stock_id');
            $table->foreignId('village_id')->constrained('wards', 'id')->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('vaccine_stock_batches', 'batch_id')->restrictOnDelete();
            $table->unsignedInteger('quantity_on_hand')->default(0);
            $table->timestamp('updated_at')->nullable();
            $table->unique(['village_id', 'batch_id'], 'village_stock_village_batch_unique');
            $table->index(['village_id', 'quantity_on_hand']);
        });

        Schema::table('vaccine_stock_transactions', function (Blueprint $table): void {
            $table->foreignId('village_id')
                ->nullable()
                ->after('batch_id')
                ->constrained('wards', 'id')
                ->restrictOnDelete();
            $table->unique(
                [
                    'village_id',
                    'reference_type',
                    'reference_id',
                    'batch_id',
                    'transaction_type_value_id',
                ],
                'village_stock_transaction_reference_unique'
            );
        });

        Schema::table('vaccine_request_items', function (Blueprint $table): void {
            $table->unsignedInteger('received_quantity')->nullable()->after('approved_quantity');
        });

        $categoryId = DB::table('master_data_categories')
            ->where('key', 'stock-transaction-type')
            ->value('id');

        if ($categoryId === null) {
            $categoryId = DB::table('master_data_categories')->insertGetId([
                'key' => 'stock-transaction-type',
                'name' => 'Stock Transaction Type',
                'description' => self::STOCK_TYPE_MARKER,
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ([
            ['key' => 'receipt', 'value' => 'Stock Receipt', 'label' => 'Receipt'],
            ['key' => 'dispatch', 'value' => 'Stock Dispatch', 'label' => 'Dispatch'],
            ['key' => 'adjustment', 'value' => 'Stock Adjustment', 'label' => 'Adjustment'],
            ['key' => 'administration', 'value' => 'Village Stock Administration', 'label' => 'Administration'],
        ] as $sortOrder => $type) {
            $exists = DB::table('master_data_items')
                ->where('master_data_category_id', $categoryId)
                ->where('key', $type['key'])
                ->exists();

            if (! $exists) {
                DB::table('master_data_items')->insert([
                    'master_data_category_id' => $categoryId,
                    'key' => $type['key'],
                    'value' => $type['value'],
                    'label' => $type['label'],
                    'description' => self::STOCK_TYPE_MARKER,
                    'sort_order' => $sortOrder + 1,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        $category = DB::table('master_data_categories')
            ->where('key', 'stock-transaction-type')
            ->first();

        if ($category) {
            DB::table('master_data_items')
                ->where('master_data_category_id', $category->id)
                ->where('description', self::STOCK_TYPE_MARKER)
                ->delete();

            $hasItems = DB::table('master_data_items')
                ->where('master_data_category_id', $category->id)
                ->exists();
            if (! $hasItems && $category->description === self::STOCK_TYPE_MARKER) {
                DB::table('master_data_categories')
                    ->where('id', $category->id)
                    ->delete();
            }
        }

        Schema::table('vaccine_request_items', function (Blueprint $table): void {
            $table->dropColumn('received_quantity');
        });

        Schema::table('vaccine_stock_transactions', function (Blueprint $table): void {
            $table->dropUnique('village_stock_transaction_reference_unique');
            $table->dropConstrainedForeignId('village_id');
        });

        Schema::dropIfExists('village_vaccine_stock');
    }
};
