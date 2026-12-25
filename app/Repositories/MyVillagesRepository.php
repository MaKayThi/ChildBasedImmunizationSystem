<?php

namespace App\Repositories;

use App\Contracts\MyVillagesInterface;
use App\Models\Child;
use App\Models\Ward;
use App\Support\VaccinationCoverage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MyVillagesRepository extends BaseRepository implements MyVillagesInterface
{
    public function __construct()
    {
        parent::__construct('Ward');
    }

    public function activeWardIds(int $userId): Collection
    {
        return DB::table('health_worker_assignments')
            ->where('health_worker_id', $userId)
            ->where('is_active', true)
            ->whereNull('ended_at')
            ->pluck('ward_id')
            ->unique()
            ->values();
    }

    public function assignedWards(int $userId): Collection
    {
        return DB::table('health_worker_assignments')
            ->join('wards', 'health_worker_assignments.ward_id', '=', 'wards.id')
            ->where('health_worker_assignments.health_worker_id', $userId)
            ->where('health_worker_assignments.is_active', true)
            ->whereNull('health_worker_assignments.ended_at')
            ->orderBy('wards.name')
            ->get(['wards.id', 'wards.name']);
    }

    public function summary(int $userId): array
    {
        $wardIds = $this->activeWardIds($userId);

        $childrenCount = DB::query()
            ->fromSub($this->childLocations(), 'child_locations')
            ->whereIn('child_locations.ward_id', $wardIds)
            ->distinct()
            ->count('child_locations.child_id');

        $dueChildren = DB::table('vaccination_schedules')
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
            ->whereDate('vaccination_schedules.due_date', '>=', today()->toDateString())
            ->whereDate('vaccination_schedules.due_date', '<=', today()->addDays(30)->toDateString())
            ->distinct()
            ->count('vaccination_schedules.child_id');

        $upcomingSessions = DB::table('vaccination_sessions')
            ->whereIn('village_id', $wardIds)
            ->whereDate('session_date', '>=', today()->toDateString())
            ->count();

        return [
            'assigned_villages' => $wardIds->count(),
            'children' => $childrenCount,
            'due_children' => $dueChildren,
            'upcoming_sessions' => $upcomingSessions,
        ];
    }

    public function paginateVillages(
        int $userId,
        array $filters
    ): LengthAwarePaginator {
        return $this->villageQuery($userId, $filters)
            ->paginate(10)
            ->withQueryString();
    }

    public function villagesForExport(
        int $userId,
        array $filters
    ): Collection {
        return $this->villageQuery($userId, $filters)->get();
    }

    public function findAssignedVillage(int $userId, int $wardId): ?object
    {
        return $this->villageQuery($userId, ['ward_id' => $wardId])->first();
    }


    public function findAssignedWard(int $userId, int $wardId): ?Ward
    {
        return $this->query()
        ->whereKey($wardId)
        ->whereHas('healthWorkerAssignments', function ($query) use ($userId) {
            $query->where('health_worker_id', $userId)
                ->where('is_active', true)
                ->whereNull('ended_at');
        })
        ->first();
    }

    public function childrenInVillage(int $userId, int $wardId): LengthAwarePaginator
    {
        return Child::query()
            ->whereHas('guardian', fn (EloquentBuilder $query) => $query
                ->where('ward_id', $wardId)
                ->orWhere(fn (EloquentBuilder $addressFallback) => $addressFallback
                    ->whereNull('ward_id')
                    ->whereHas('user.userAddresses', fn (EloquentBuilder $addresses) => $addresses
                        ->where('ward_id', $wardId)
                        ->where('is_active', true)
                        ->whereNull('ended_at'))))
            ->whereExists(fn (QueryBuilder $query) => $query
                ->selectRaw('1')
                ->from('health_worker_assignments')
                ->where('health_worker_id', $userId)
                ->where('ward_id', $wardId)
                ->where('is_active', true)
                ->whereNull('ended_at'))
            ->with([
                'sexValue:id,label',
                'guardian:guardian_id,user_id,ward_id,full_name',
                'guardian.user:id,first_name,middle_name,last_name',
            ])
            ->orderBy('full_name')
            ->paginate(10)
            ->withQueryString();
    }

    public function upcomingSessions(int $userId, int $wardId): Collection
    {
        return DB::table('vaccination_sessions')
            ->where('village_id', $wardId)
            ->whereDate('session_date', '>=', today()->toDateString())
            ->whereExists(function ($query) use ($userId, $wardId): void {
                $query->selectRaw('1')
                    ->from('health_worker_assignments')
                    ->where('health_worker_assignments.health_worker_id', $userId)
                    ->where('health_worker_assignments.ward_id', $wardId)
                    ->where('health_worker_assignments.is_active', true)
                    ->whereNull('health_worker_assignments.ended_at');
            })
            ->orderBy('session_date')
            ->limit(5)
            ->get(['session_id', 'session_date', 'session_name']);
    }

    private function villageQuery(int $userId, array $filters = []): QueryBuilder
    {
        $today = today()->toDateString();
        $dueThrough = today()->addDays(30)->toDateString();

        $villageMetrics = DB::query()
            ->fromSub($this->childLocations(), 'child_locations')
            ->leftJoin(
                'vaccination_records',
                'child_locations.child_id',
                '=',
                'vaccination_records.child_id'
            )
            ->groupBy('child_locations.ward_id')
            ->select('child_locations.ward_id')
            ->selectRaw('COUNT(DISTINCT child_locations.child_id) AS children_count')
            ->selectRaw('COUNT(DISTINCT vaccination_records.child_id) AS vaccinated_children');

        $scheduleCoverageMetrics = DB::query()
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

        $userHouseholds = DB::table('user_addresses')
            ->where('user_addresses.is_active', true)
            ->whereNull('user_addresses.ended_at')
            ->groupBy('user_addresses.ward_id')
            ->select('user_addresses.ward_id')
            ->selectRaw('COUNT(DISTINCT user_addresses.user_id) AS households');

        $directHouseholds = DB::table('guardians')
            ->leftJoin('children', 'guardians.guardian_id', '=', 'children.guardian_id')
            ->whereNull('guardians.user_id')
            ->whereNotNull('guardians.ward_id')
            ->groupBy('guardians.ward_id')
            ->select('guardians.ward_id')
            ->selectRaw(
                'COUNT(DISTINCT children.household_id) + COUNT(DISTINCT CASE WHEN children.household_id IS NULL THEN guardians.guardian_id END) AS households'
            );

        $householdMetrics = DB::table('wards')
            ->leftJoinSub(
                $userHouseholds,
                'user_households',
                fn ($join) => $join->on(
                    'wards.id',
                    '=',
                    'user_households.ward_id'
                )
            )
            ->leftJoinSub(
                $directHouseholds,
                'direct_households',
                fn ($join) => $join->on(
                    'wards.id',
                    '=',
                    'direct_households.ward_id'
                )
            )
            ->select('wards.id as ward_id')
            ->selectRaw(
                'COALESCE(user_households.households, 0) + COALESCE(direct_households.households, 0) AS households'
            );

        $dueMetrics = DB::table('vaccination_schedules')
            ->joinSub(
                $this->childLocations(),
                'child_locations',
                fn ($join) => $join->on(
                    'vaccination_schedules.child_id',
                    '=',
                    'child_locations.child_id'
                )
            )
            ->whereNull('vaccination_schedules.completed_at')
            ->whereNotNull('vaccination_schedules.due_date')
            ->whereDate('vaccination_schedules.due_date', '>=', $today)
            ->whereDate('vaccination_schedules.due_date', '<=', $dueThrough)
            ->groupBy('child_locations.ward_id')
            ->select('child_locations.ward_id')
            ->selectRaw(
                'COUNT(DISTINCT vaccination_schedules.child_id) AS due_children'
            );

        $sessionMetrics = DB::table('vaccination_sessions')
            ->whereDate('session_date', '>=', $today)
            ->groupBy('village_id')
            ->select('village_id')
            ->selectRaw('COUNT(*) AS upcoming_sessions')
            ->selectRaw('MIN(session_date) AS next_session_date');

        $query = DB::table('health_worker_assignments')
            ->join('wards', 'health_worker_assignments.ward_id', '=', 'wards.id')
            ->leftJoin('townships', 'wards.township_id', '=', 'townships.id')
            ->leftJoinSub(
                $villageMetrics,
                'village_metrics',
                fn ($join) => $join->on('wards.id', '=', 'village_metrics.ward_id')
            )
            ->leftJoinSub(
                $scheduleCoverageMetrics,
                'schedule_coverage',
                fn ($join) => $join->on('wards.id', '=', 'schedule_coverage.ward_id')
            )
            ->leftJoinSub(
                $householdMetrics,
                'household_metrics',
                fn ($join) => $join->on('wards.id', '=', 'household_metrics.ward_id')
            )
            ->leftJoinSub(
                $dueMetrics,
                'due_metrics',
                fn ($join) => $join->on('wards.id', '=', 'due_metrics.ward_id')
            )
            ->leftJoinSub(
                $sessionMetrics,
                'session_metrics',
                fn ($join) => $join->on('wards.id', '=', 'session_metrics.village_id')
            )
            ->where('health_worker_assignments.health_worker_id', $userId)
            ->where('health_worker_assignments.is_active', true)
            ->whereNull('health_worker_assignments.ended_at')
            ->select([
                'health_worker_assignments.id as assignment_id',
                'health_worker_assignments.assigned_at',
                'wards.id as ward_id',
                'wards.name as village_name',
                'townships.name as township_name',
            ])
            ->selectRaw('COALESCE(household_metrics.households, 0) AS households')
            ->selectRaw('COALESCE(village_metrics.children_count, 0) AS children_count')
            ->selectRaw('COALESCE(village_metrics.vaccinated_children, 0) AS vaccinated_children')
            ->selectRaw('COALESCE(schedule_coverage.eligible_children, 0) AS eligible_children')
            ->selectRaw('COALESCE(schedule_coverage.up_to_date_children, 0) AS up_to_date_children')
            ->selectRaw('COALESCE(due_metrics.due_children, 0) AS due_children')
            ->selectRaw('COALESCE(session_metrics.upcoming_sessions, 0) AS upcoming_sessions')
            ->selectRaw('session_metrics.next_session_date AS next_session_date')
            ->selectSub(
                DB::table('vaccination_sessions')
                    ->select('session_name')
                    ->whereColumn('village_id', 'wards.id')
                    ->whereDate('session_date', '>=', $today)
                    ->orderBy('session_date')
                    ->limit(1),
                'next_session_name'
            )
            ->orderBy('wards.name');

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);

            if ($search !== '') {
                $query->where(function (QueryBuilder $query) use ($search): void {
                    $query->where('wards.name', 'like', "%{$search}%")
                        ->orWhere('townships.name', 'like', "%{$search}%");
                });
            }
        }

        if (! empty($filters['ward_id'])) {
            $query->where('wards.id', (int) $filters['ward_id']);
        }

        return $query;
    }

    private function childLocations(): QueryBuilder
    {
        return DB::table('children')
            ->join('guardians', 'children.guardian_id', '=', 'guardians.guardian_id')
            ->leftJoin('user_addresses', function ($join): void {
                $join->on('guardians.user_id', '=', 'user_addresses.user_id')
                    ->where('user_addresses.is_active', true)
                    ->whereNull('user_addresses.ended_at');
            })
            ->where(fn (QueryBuilder $query) => $query
                ->whereNotNull('guardians.ward_id')
                ->orWhereNotNull('user_addresses.ward_id'))
            ->select('children.child_id')
            ->selectRaw('COALESCE(guardians.ward_id, user_addresses.ward_id) AS ward_id');
    }

}
