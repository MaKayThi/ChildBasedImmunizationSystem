<?php

namespace App\Repositories;

use App\Contracts\ImmunizationMonitoringInterface;
use App\Models\Child;
use App\Models\FollowUpLog;
use App\Models\VaccinationRecord;
use App\Models\VaccinationSession;
use Illuminate\Support\Facades\DB;

class ImmunizationMonitoringRepository extends BaseRepository implements ImmunizationMonitoringInterface
{
    public function __construct()
    {
        parent::__construct('VaccinationRecord');
    }

    public function monitoringData(): array
    {
        $registeredChildren = Child::query()->count();

        $vaccinatedChildren = VaccinationRecord::query()
            ->distinct()
            ->count('child_id');

        $totalDoses = VaccinationRecord::query()->count();
        $sessionCount = VaccinationSession::query()->count();
        $followUpCount = FollowUpLog::query()->count();

        $today = today()->toDateString();
        $nextSevenDays = today()->addDays(7)->toDateString();

        $followUpsDue = FollowUpLog::query()
            ->whereNotNull('next_follow_up_date')
            ->whereDate('next_follow_up_date', '<=', $today)
            ->count();

        $coveragePercent = $registeredChildren > 0
            ? (int) round($vaccinatedChildren / $registeredChildren * 100)
            : 0;

        $coverageByVaccine = DB::table('vaccines')
            ->leftJoin(
                'vaccination_records',
                'vaccines.vaccine_id',
                '=',
                'vaccination_records.vaccine_id'
            )
            ->where('vaccines.is_active', true)
            ->groupBy('vaccines.vaccine_id', 'vaccines.vaccine_name')
            ->select('vaccines.vaccine_name')
            ->selectRaw(
                'COUNT(DISTINCT vaccination_records.child_id) AS children_covered'
            )
            ->orderByDesc('children_covered')
            ->orderBy('vaccines.vaccine_name')
            ->limit(8)
            ->get()
            ->map(function ($vaccine) use ($registeredChildren) {
                $vaccine->coverage_percent = $registeredChildren > 0
                    ? (int) round(
                        $vaccine->children_covered / $registeredChildren * 100
                    )
                    : 0;

                return $vaccine;
            });

        /*
         * Resolve one village per child.
         * Prefer the guardian's directly assigned ward.
         * Otherwise, use the primary active address, then the most
         * recently assigned active address.
         */
        $childLocations = DB::table('children')
            ->join(
                'guardians',
                'children.guardian_id',
                '=',
                'guardians.guardian_id'
            )
            ->select('children.child_id')
            ->selectRaw("
                COALESCE(
                    guardians.ward_id,
                    (
                        SELECT ua.ward_id
                        FROM user_addresses AS ua
                        WHERE ua.user_id = guardians.user_id
                            AND ua.is_active = 1
                            AND ua.ended_at IS NULL
                        ORDER BY
                            ua.is_primary DESC,
                            ua.assigned_at DESC,
                            ua.address_id DESC
                        LIMIT 1
                    )
                ) AS ward_id
            ");

        $villageComparison = DB::table('wards')
            ->joinSub(
                $childLocations,
                'child_locations',
                fn ($join) => $join->on(
                    'wards.id',
                    '=',
                    'child_locations.ward_id'
                )
            )
            ->join(
                'children',
                'child_locations.child_id',
                '=',
                'children.child_id'
            )
            ->leftJoin(
                'vaccination_records',
                'children.child_id',
                '=',
                'vaccination_records.child_id'
            )
            ->groupBy('wards.id', 'wards.name')
            ->select('wards.id', 'wards.name')
            ->selectRaw(
                'COUNT(DISTINCT children.child_id) AS registered_children'
            )
            ->selectRaw(
                'COUNT(DISTINCT vaccination_records.child_id) AS vaccinated_children'
            )
            ->orderByRaw(
                'CASE WHEN COUNT(DISTINCT children.child_id) = 0 THEN 0
                ELSE COUNT(DISTINCT vaccination_records.child_id) * 100.0
                / COUNT(DISTINCT children.child_id) END DESC'
            )
            ->limit(6)
            ->get()
            ->map(function ($village) {
                $village->coverage_percent = (int) round(
                    $village->registered_children > 0
                        ? $village->vaccinated_children
                            / $village->registered_children * 100
                        : 0
                );

                return $village;
            });

        $recentSessions = VaccinationSession::query()
            ->with(
                config(
                    'eager.models.' . VaccinationSession::class . '.eager_load',
                    []
                )
            )
            ->withCount(['children', 'vaccines'])
            ->orderByDesc('session_date')
            ->limit(6)
            ->get();

        /*
         * Aggregate follow-ups by due-date category.
         * No child names, child IDs, or individual follow-up records
         * are returned to the Admin monitoring view.
         */
        $followUpSummary = DB::table('follow_up_logs')
            ->whereNotNull('next_follow_up_date')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN next_follow_up_date < ? THEN 1 ELSE 0 END), 0) AS overdue',
                [$today]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN next_follow_up_date = ? THEN 1 ELSE 0 END), 0) AS due_today',
                [$today]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN next_follow_up_date > ? AND next_follow_up_date <= ? THEN 1 ELSE 0 END), 0) AS due_next_7_days',
                [$today, $nextSevenDays]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN next_follow_up_date > ? THEN 1 ELSE 0 END), 0) AS later',
                [$nextSevenDays]
            )
            ->first();

        /*
         * Aggregate due and overdue follow-ups by village.
         * The childLocations subquery ensures one village per child,
         * avoiding duplicate counts from multiple active addresses.
         */
        $followUpVillageWorkload = DB::table('follow_up_logs')
            ->joinSub(
                $childLocations,
                'child_locations',
                fn ($join) => $join->on(
                    'follow_up_logs.child_id',
                    '=',
                    'child_locations.child_id'
                )
            )
            ->join(
                'wards',
                'child_locations.ward_id',
                '=',
                'wards.id'
            )
            ->whereNotNull('follow_up_logs.next_follow_up_date')
            ->whereDate(
                'follow_up_logs.next_follow_up_date',
                '<=',
                $nextSevenDays
            )
            ->groupBy('wards.id', 'wards.name')
            ->select('wards.id', 'wards.name')
            ->selectRaw(
                'SUM(CASE WHEN follow_up_logs.next_follow_up_date < ? THEN 1 ELSE 0 END) AS overdue',
                [$today]
            )
            ->selectRaw(
                'SUM(CASE WHEN follow_up_logs.next_follow_up_date = ? THEN 1 ELSE 0 END) AS due_today',
                [$today]
            )
            ->selectRaw(
                'SUM(CASE WHEN follow_up_logs.next_follow_up_date > ? AND follow_up_logs.next_follow_up_date <= ? THEN 1 ELSE 0 END) AS due_next_7_days',
                [$today, $nextSevenDays]
            )
            ->orderByRaw('COUNT(*) DESC')
            ->limit(8)
            ->get();

        $healthWorkerActivities = DB::table('vaccination_records')
            ->join(
                'users',
                'vaccination_records.administered_by_user_id',
                '=',
                'users.id'
            )
            ->groupBy(
                'users.id',
                'users.first_name',
                'users.middle_name',
                'users.last_name'
            )
            ->select(
                'users.id',
                'users.first_name',
                'users.middle_name',
                'users.last_name'
            )
            ->selectRaw('COUNT(*) AS doses_administered')
            ->selectRaw(
                'MAX(vaccination_records.administered_at) AS last_activity_at'
            )
            ->orderByDesc('doses_administered')
            ->limit(6)
            ->get();

        return [
            'stats' => [
                'registered_children' => $registeredChildren,
                'vaccinated_children' => $vaccinatedChildren,
                'total_doses' => $totalDoses,
                'sessions' => $sessionCount,
                'follow_ups' => $followUpCount,
                'follow_ups_due' => $followUpsDue,
                'coverage_percent' => $coveragePercent,
            ],
            'coverageByVaccine' => $coverageByVaccine,
            'villageComparison' => $villageComparison,
            'recentSessions' => $recentSessions,
            'followUpSummary' => $followUpSummary,
            'followUpVillageWorkload' => $followUpVillageWorkload,
            'healthWorkerActivities' => $healthWorkerActivities,
        ];
    }
}
