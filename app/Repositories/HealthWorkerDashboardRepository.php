<?php

namespace App\Repositories;

use App\Contracts\HealthWorkerDashboardInterface;
use App\Models\Child;
use App\Models\User;
use App\Models\VaccinationRecord;
use App\Models\VaccinationSchedule;
use App\Models\VaccinationSession;
use App\Models\VaccineRequest;
use App\Support\VaccinationCoverage;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HealthWorkerDashboardRepository extends BaseRepository implements HealthWorkerDashboardInterface
{
    public function __construct()
    {
        parent::__construct('Ward');
    }

    public function getDashboardData(int $userId): array
    {
        $user = User::query()->findOrFail($userId);

        $assignments = $user->activeHealthWorkerAssignments()
            ->with('ward.township')
            ->get();

        $wardIds = $assignments->pluck('ward_id')->unique()->values();

        $today = today()->toDateString();
        $tomorrow = today()->addDay()->toDateString();
        $dueThrough = today()->addDays(30)->toDateString();

        // Resolve each child's effective village:
        // guardian ward first, active parent address only as fallback.
        $childLocations = $this->childLocations();

       $assignedChildIds = (clone $childLocations)
            ->whereIn(
            DB::raw('COALESCE(guardians.ward_id, user_addresses.ward_id)'),
            $wardIds
        )
        ->select('children.child_id');

        $childrenQuery = Child::query()
            ->whereIn('child_id', $assignedChildIds);

        $totalChildren = (clone $childrenQuery)->count();
        $eligibleChildren = (clone $childrenQuery)
            ->whereIn('child_id', VaccinationCoverage::eligibleChildIds($today))
            ->count();
        $upToDateChildren = (clone $childrenQuery)
            ->whereIn('child_id', VaccinationCoverage::upToDateChildIds($today))
            ->count();

        $vaccinatedChildren = (clone $childrenQuery)
            ->whereHas('vaccinationRecords')
            ->count();

        $doseReachPercent = $totalChildren > 0
            ? (int) round($vaccinatedChildren / $totalChildren * 100)
            : 0;
        $upToDatePercent = $eligibleChildren > 0
            ? (int) round($upToDateChildren / $eligibleChildren * 100)
            : 0;

        $pendingSchedules = VaccinationSchedule::query()
            ->whereIn('child_id', $assignedChildIds)
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->whereDoesntHave('status', fn ($query) => $query->where('key', 'skipped'));

        $dueCount = (clone $pendingSchedules)
            ->whereDate('due_date', '>', $today)
            ->whereDate('due_date', '<=', $dueThrough)
            ->count();

        $overdueCount = (clone $pendingSchedules)
            ->whereDate('due_date', '<=', $today)
            ->count();

        $dueByWard = DB::table('vaccination_schedules')
            ->joinSub(
                $this->childLocations(),
                'child_locations',
                fn ($join) => $join->on(
                    'vaccination_schedules.child_id',
                    '=',
                    'child_locations.child_id'
                )
            )
            ->whereIn('child_locations.ward_id', $wardIds)
            ->whereNull('vaccination_schedules.completed_at')
            ->whereNotNull('vaccination_schedules.due_date')
            ->groupBy('child_locations.ward_id')
            ->select('child_locations.ward_id')
            ->selectRaw(
                'COUNT(DISTINCT CASE
                    WHEN vaccination_schedules.due_date BETWEEN ? AND ?
                    THEN vaccination_schedules.child_id
                END) AS due_children',
                [$tomorrow, $dueThrough]
            )
            ->get()
            ->keyBy('ward_id');

        $villageScheduleCoverage = DB::query()
            ->fromSub($this->childLocations(), 'coverage_locations')
            ->joinSub(
                VaccinationCoverage::eligibleChildIds($today),
                'due_child_ids',
                fn ($join) => $join->on(
                    'coverage_locations.child_id',
                    '=',
                    'due_child_ids.child_id'
                )
            )
            ->leftJoinSub(
                VaccinationCoverage::upToDateChildIds($today),
                'up_to_date_child_ids',
                fn ($join) => $join->on(
                    'coverage_locations.child_id',
                    '=',
                    'up_to_date_child_ids.child_id'
                )
            )
            ->groupBy('coverage_locations.ward_id')
            ->select('coverage_locations.ward_id')
            ->selectRaw('COUNT(DISTINCT due_child_ids.child_id) AS eligible_children')
            ->selectRaw('COUNT(DISTINCT up_to_date_child_ids.child_id) AS up_to_date_children');

        $villageStats = DB::table('wards')
            ->leftJoin('townships', 'wards.township_id', '=', 'townships.id')
            ->leftJoinSub(
                $this->childLocations(),
                'child_locations',
                fn ($join) => $join->on(
                    'wards.id',
                    '=',
                    'child_locations.ward_id'
                )
            )
            ->leftJoin(
                'vaccination_records',
                'child_locations.child_id',
                '=',
                'vaccination_records.child_id'
            )
            ->leftJoinSub(
                $villageScheduleCoverage,
                'schedule_coverage',
                fn ($join) => $join->on(
                    'wards.id',
                    '=',
                    'schedule_coverage.ward_id'
                )
            )
            ->whereIn('wards.id', $wardIds)
            ->groupBy(
                'wards.id',
                'wards.name',
                'townships.name',
                'schedule_coverage.eligible_children',
                'schedule_coverage.up_to_date_children'
            )
            ->select(
                'wards.id',
                'wards.name',
                'townships.name as township_name'
            )
            ->selectRaw(
                'COUNT(DISTINCT child_locations.child_id) AS registered_children'
            )
            ->selectRaw(
                'COUNT(DISTINCT vaccination_records.child_id) AS vaccinated_children'
            )
            ->selectRaw(
                'COALESCE(schedule_coverage.eligible_children, 0) AS eligible_children'
            )
            ->selectRaw(
                'COALESCE(schedule_coverage.up_to_date_children, 0) AS up_to_date_children'
            )
            ->orderBy('wards.name')
            ->get()
            ->map(function ($village) use ($dueByWard): object {
                $village->registered_children = (int) $village->registered_children;
                $village->vaccinated_children = (int) $village->vaccinated_children;
                $village->eligible_children = (int) $village->eligible_children;
                $village->up_to_date_children = (int) $village->up_to_date_children;
                $village->due_children = (int) (
                    $dueByWard->get($village->id)->due_children ?? 0
                );

                $village->dose_reach_percent = $village->registered_children > 0
                    ? (int) round(
                        $village->vaccinated_children
                        / $village->registered_children * 100
                    )
                    : 0;
                $village->up_to_date_percent = $village->eligible_children > 0
                    ? (int) round(
                        $village->up_to_date_children
                        / $village->eligible_children * 100
                    )
                    : 0;

                return $village;
            });

        $maxVillageDueChildren = max(
            1,
            (int) $villageStats->max('due_children')
        );

        $villages = $villageStats
            ->take(5)
            ->map(function ($village) use ($maxVillageDueChildren) {
                $village->due_bar_percent = $village->due_children > 0
                    ? (int) round(
                        $village->due_children
                        / $maxVillageDueChildren * 100
                    )
                    : 0;

                return $village;
            });

        $childrenNeedingVaccination = (clone $pendingSchedules)
            ->with([
                'child:child_id,full_name',
                'vaccine:vaccine_id,vaccine_name',
            ])
            ->whereDate('due_date', '<=', $dueThrough)
            ->orderBy('due_date')
            ->limit(6)
            ->get();

        $upcomingSessions = VaccinationSession::query()
            ->with('village:id,name')
            ->withCount('children')
            ->whereIn('village_id', $wardIds)
            ->whereDate('session_date', '>=', $today)
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get();

        $recentRecords = VaccinationRecord::query()
            ->with([
                'child:child_id,full_name',
                'vaccine:vaccine_id,vaccine_name',
            ])
            ->where('administered_by_user_id', $userId)
            ->whereIn('child_id', $assignedChildIds)
            ->orderByDesc('administered_at')
            ->limit(5)
            ->get();

        $vaccineRequests = VaccineRequest::query()
            ->with([
                'village:id,name',
                'status:id,label',
            ])
            ->where('requested_by_user_id', $userId)
            ->whereIn('village_id', $wardIds)
            ->orderByDesc('request_id')
            ->limit(5)
            ->get();

        return [
            'stats' => [
                [
                    'label' => 'Total Children',
                    'value' => $totalChildren,
                    'description' => 'Children in your assigned villages',
                    'icon' => 'users-round',
                    'tone' => 'sky',
                ],
                [
                    'label' => 'Vaccinated Children',
                    'value' => $vaccinatedChildren,
                    'description' => 'Children with a recorded dose',
                    'icon' => 'check-circle',
                    'tone' => 'emerald',
                ],
                [
                    'label' => 'Due for Vaccination',
                    'value' => $dueCount,
                    'description' => 'Doses due within the next 30 days',
                    'icon' => 'calendar-check',
                    'tone' => 'amber',
                ],
                [
                    'label' => 'Overdue Cases',
                    'value' => $overdueCount,
                    'description' => 'Incomplete doses past their due date',
                    'icon' => 'triangle-alert',
                    'tone' => 'rose',
                ],
            ],
            'assignments' => $assignments,
            'villages' => $villages,
            'assignedVillageCount' => $assignments->count(),
            'coveragePercent' => $upToDatePercent,
            'doseReachPercent' => $doseReachPercent,
            'eligibleChildren' => $eligibleChildren,
            'upToDateChildren' => $upToDateChildren,
            'vaccinatedChildren' => $vaccinatedChildren,
            'totalChildren' => $totalChildren,
            'childrenNeedingVaccination' => $childrenNeedingVaccination,
            'upcomingSessions' => $upcomingSessions,
            'recentRecords' => $recentRecords,
            'vaccineRequests' => $vaccineRequests,
        ];
    }

    private function childLocations(): QueryBuilder
    {
        return DB::table('children')
            ->join(
                'guardians',
                'children.guardian_id',
                '=',
                'guardians.guardian_id'
            )
            ->leftJoin('user_addresses', function ($join): void {
                $join->on(
                    'guardians.user_id',
                    '=',
                    'user_addresses.user_id'
                )
                    ->where('user_addresses.is_active', true)
                    ->whereNull('user_addresses.ended_at');
            })
            ->where(function (QueryBuilder $query): void {
                $query->whereNotNull('guardians.ward_id')
                    ->orWhereNotNull('user_addresses.ward_id');
            })
            ->select('children.child_id')
            ->selectRaw(
                'COALESCE(guardians.ward_id, user_addresses.ward_id) AS ward_id'
            );
    }
}