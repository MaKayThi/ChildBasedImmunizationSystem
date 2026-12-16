<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('master_data_categories') || ! Schema::hasTable('master_data_items')) {
            return;
        }

        $categoryId = DB::table('master_data_categories')
            ->where('key', 'status')
            ->value('id');

        if (! $categoryId) {
            return;
        }

        foreach ([
            'present' => 'Present',
            'absent' => 'Absent',
        ] as $key => $label) {
            DB::table('master_data_items')->updateOrInsert(
                [
                    'master_data_category_id' => $categoryId,
                    'key' => $key,
                ],
                [
                    'value' => $label,
                    'label' => $label,
                    'description' => null,
                    'sort_order' => $key === 'present' ? 14 : 15,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
    }
};
