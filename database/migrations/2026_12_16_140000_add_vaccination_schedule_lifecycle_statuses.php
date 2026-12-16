<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const MIGRATION_MARKER = 'Added by vaccination schedule lifecycle status migration.';

    public function up(): void
    {
        $now = now();
        $category = DB::table('master_data_categories')
            ->where('key', 'status')
            ->first();

        if (! $category) {
            $categoryId = DB::table('master_data_categories')->insertGetId([
                'key' => 'status',
                'name' => 'General Status',
                'description' => self::MIGRATION_MARKER,
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $categoryId = $category->id;
        }

        foreach ([
            ['key' => 'upcoming', 'value' => 'Upcoming'],
            ['key' => 'overdue', 'value' => 'Overdue'],
            ['key' => 'skipped', 'value' => 'Skipped'],
        ] as $status) {
            $exists = DB::table('master_data_items')
                ->where('master_data_category_id', $categoryId)
                ->where('key', $status['key'])
                ->exists();

            if (! $exists) {
                DB::table('master_data_items')->insert([
                    'master_data_category_id' => $categoryId,
                    'key' => $status['key'],
                    'value' => $status['value'],
                    'label' => $status['value'],
                    'description' => self::MIGRATION_MARKER,
                    'sort_order' => 100,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        $categoryId = DB::table('master_data_categories')
            ->where('key', 'status')
            ->value('id');

        if (! $categoryId) {
            return;
        }

        DB::table('master_data_items')
            ->where('master_data_category_id', $categoryId)
            ->whereIn('key', ['upcoming', 'overdue', 'skipped'])
            ->where('description', self::MIGRATION_MARKER)
            ->delete();

        $categoryHasItems = DB::table('master_data_items')
            ->where('master_data_category_id', $categoryId)
            ->exists();

        if (! $categoryHasItems) {
            DB::table('master_data_categories')
                ->where('id', $categoryId)
                ->where('description', self::MIGRATION_MARKER)
                ->delete();
        }
    }
};
