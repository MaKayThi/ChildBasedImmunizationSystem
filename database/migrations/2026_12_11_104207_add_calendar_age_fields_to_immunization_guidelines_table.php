
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('immunization_guidelines', function (Blueprint $table) {
            $table->unsignedInteger('recommended_age_months')
                ->nullable()
                ->after('recommended_age_days');

            $table->unsignedInteger('minimum_age_months')
                ->nullable()
                ->after('minimum_age_days');

            $table->unsignedInteger('maximum_age_days')
                ->nullable()
                ->after('minimum_age_months');

            $table->unsignedInteger('maximum_age_months')
                ->nullable()
                ->after('maximum_age_days');

            $table->unsignedInteger('minimum_interval_months')
                ->nullable()
                ->after('minimum_interval_days');
        });
    }

    public function down(): void
    {
        Schema::table('immunization_guidelines', function (Blueprint $table) {
            $table->dropColumn([
                'recommended_age_months',
                'minimum_age_months',
                'maximum_age_days',
                'maximum_age_months',
                'minimum_interval_months',
            ]);
        });
    }
};
