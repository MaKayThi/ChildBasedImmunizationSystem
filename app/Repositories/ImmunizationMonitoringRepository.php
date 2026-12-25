<?php

namespace App\Repositories;

use App\Contracts\ImmunizationMonitoringInterface;
use App\Models\Child;
use App\Models\FollowUpLog;
use App\Models\VaccinationRecord;
use App\Models\VaccinationSession;
use App\Support\VaccinationCoverage;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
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
        $eligibleChildren = Child::query()
            ->whereIn('child_id', VaccinationCoverage::eligibleChildIds($today))
            ->count();
        $upToDateChildren = Child::query()
            ->whereIn('child_id', VaccinationCoverage::upToDateChildIds($today))
            ->count();

        $followUpsDue = FollowUpLog::query()
            ->whereNotNull('next_follow_up_date')
            ->whereDate('next_follow_up_date', '<=', $today)
            ->count();

        $doseReachPercent = $registeredChildren > 0
            ? (int) round($vaccinatedChildren / $registeredChildren * 100)
            : 0;
        $upToDatePercent = $eligibleChildren > 0
            ? (int) round($upToDateChildren / $eligibleChildren * 100)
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
                $vaccine->dose_reach_percent = $registeredChildren > 0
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
            ->leftJoinSub(
                VaccinationCoverage::eligibleChildIds($today),
                'due_child_ids',
                fn ($join) => $join->on(
                    'children.child_id',
                    '=',
                    'due_child_ids.child_id'
                )
            )
            ->leftJoinSub(
                VaccinationCoverage::upToDateChildIds($today),
                'up_to_date_child_ids',
                fn ($join) => $join->on(
                    'children.child_id',
                    '=',
                    'up_to_date_child_ids.child_id'
                )
            )
            ->groupBy('wards.id', 'wards.name')
            ->select('wards.id', 'wards.name')
            ->selectRaw(
                'COUNT(DISTINCT children.child_id) AS registered_children'
            )
            ->selectRaw(
                'COUNT(DISTINCT vaccination_records.child_id) AS vaccinated_children'
            )
            ->selectRaw(
                'COUNT(DISTINCT due_child_ids.child_id) AS eligible_children'
            )
            ->selectRaw(
                'COUNT(DISTINCT up_to_date_child_ids.child_id) AS up_to_date_children'
            )
            ->orderByRaw(
                'CASE WHEN COUNT(DISTINCT due_child_ids.child_id) = 0 THEN 0
                ELSE COUNT(DISTINCT up_to_date_child_ids.child_id) * 100.0
                / COUNT(DISTINCT due_child_ids.child_id) END DESC'
            )
            ->limit(6)
            ->get()
            ->map(function ($village) {
                $village->dose_reach_percent = (int) round(
                    $village->registered_children > 0
                        ? $village->vaccinated_children
                            / $village->registered_children * 100
                        : 0
                );
                $village->up_to_date_percent = (int) round(
                    $village->eligible_children > 0
                        ? $village->up_to_date_children
                            / $village->eligible_children * 100
                        : 0
                );

                return $village;
            });

        $recentSessions = $this->getRecentSessions(6);
        $followUpSummary = $this->getFollowUpSummary($today, $nextSevenDays);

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

        $healthWorkerActivities = $this->getHealthWorkerActivities(6, false);

        return [
            'stats' => [
                'registered_children' => $registeredChildren,
                'vaccinated_children' => $vaccinatedChildren,
                'total_doses' => $totalDoses,
                'sessions' => $sessionCount,
                'follow_ups' => $followUpCount,
                'follow_ups_due' => $followUpsDue,
                'dose_reach_percent' => $doseReachPercent,
                'eligible_children' => $eligibleChildren,
                'up_to_date_children' => $upToDateChildren,
                'up_to_date_percent' => $upToDatePercent,
            ],
            'coverageByVaccine' => $coverageByVaccine,
            'villageComparison' => $villageComparison,
            'recentSessions' => $recentSessions,
            'followUpSummary' => $followUpSummary,
            'followUpVillageWorkload' => $followUpVillageWorkload,
            'healthWorkerActivities' => $healthWorkerActivities,
        ];
    }

    public function operationalOverview(): array
    {
        $today = today()->toDateString();
        $nextSevenDays = today()->addDays(7)->toDateString();

        return [
            'recentSessions' => $this->getRecentSessions(5, true),
            'followUpSummary' => $this->getFollowUpSummary($today, $nextSevenDays),
            'healthWorkerActivities' => $this->getHealthWorkerActivities(5, true),
        ];
    }

    private function getRecentSessions(
        int $limit,
        bool $includeAttendanceTotals = false
    ): EloquentCollection
    {
        $counts = ['children'];

        if ($includeAttendanceTotals) {
            $counts = array_merge($counts, [
                'children as present_children_count' => fn ($query) => $query
                    ->whereHas(
                        'attendanceStatus',
                        fn ($statusQuery) => $statusQuery->where('key', 'present')
                    ),
                'children as absent_children_count' => fn ($query) => $query
                    ->whereHas(
                        'attendanceStatus',
                        fn ($statusQuery) => $statusQuery->where('key', 'absent')
                    ),
                'vaccinationRecords',
            ]);
        }

        return VaccinationSession::query()
            ->with(
                config(
                    'eager.models.' . VaccinationSession::class . '.eager_load',
                    []
                )
            )
            ->withCount($counts)
            ->orderByDesc('session_date')
            ->orderByDesc('session_id')
            ->limit($limit)
            ->get();
    }

    private function getFollowUpSummary(string $today, string $nextSevenDays): object
    {
        return DB::table('follow_up_logs')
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
    }

    private function getHealthWorkerActivities(
        int $limit,
        bool $mostRecentFirst
    ): Collection
    {
        $activities = DB::table('vaccination_records')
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
            );

        return $activities
            ->orderByDesc($mostRecentFirst ? 'last_activity_at' : 'doses_administered')
            ->limit($limit)
            ->get();
    }
}
