<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class VaccinationCoverage
{
    public static function eligibleChildIds(string $asOf): Builder
    {
        return DB::table('vaccination_schedules')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $asOf)
            ->select('child_id')
            ->distinct();
    }

    public static function upToDateChildIds(string $asOf): Builder
    {
        return DB::table('vaccination_schedules as eligible_schedules')
            ->whereNotNull('eligible_schedules.due_date')
            ->whereDate('eligible_schedules.due_date', '<=', $asOf)
            ->whereNotExists(function (Builder $query) use ($asOf): void {
                $query->selectRaw('1')
                    ->from('vaccination_schedules as due_schedules')
                    ->whereColumn('due_schedules.child_id', 'eligible_schedules.child_id')
                    ->whereNotNull('due_schedules.due_date')
                    ->whereDate('due_schedules.due_date', '<=', $asOf)
                    ->whereNull('due_schedules.completed_at')
                    ->whereNotExists(function (Builder $statusQuery): void {
                        $statusQuery->selectRaw('1')
                            ->from('master_data_items as completed_status')
                            ->whereColumn('completed_status.id', 'due_schedules.status_value_id')
                            ->where('completed_status.key', 'completed');
                    })
                    ->whereNotExists(function (Builder $recordQuery): void {
                        $recordQuery->selectRaw('1')
                            ->from('vaccination_records as records')
                            ->where(function (Builder $matchQuery): void {
                                $matchQuery->whereColumn('records.schedule_id', 'due_schedules.schedule_id')
                                    ->orWhere(function (Builder $doseQuery): void {
                                        $doseQuery->whereColumn('records.child_id', 'due_schedules.child_id')
                                            ->whereColumn('records.vaccine_id', 'due_schedules.vaccine_id')
                                            ->whereColumn('records.dose_number', 'due_schedules.dose_number');
                                    });
                            });
                    });
            })
            ->select('eligible_schedules.child_id')
            ->distinct();
    }
}
