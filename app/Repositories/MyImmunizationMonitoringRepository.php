<?php

namespace App\Repositories;

use App\Contracts\MyImmunizationMonitoringInterface;
use App\Models\Child;
use App\Models\FollowUpLog;
use App\Models\MasterDataItem;
use App\Models\User;
use App\Models\VaccinationRecord;
use App\Models\VaccinationSchedule;
use App\Models\Vaccine;
use App\Models\Ward;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MyImmunizationMonitoringRepository extends BaseRepository implements MyImmunizationMonitoringInterface
{
    public function __construct()
    {
        parent::__construct('VaccinationSchedule');
    }

    public function activeWardIds(int $userId): SupportCollection
    {
        return User::query()
            ->findOrFail($userId)
            ->activeHealthWorkerAssignments()
            ->pluck('ward_id')
            ->unique()
            ->values();
    }

    public function assignedVillages(SupportCollection $wardIds): SupportCollection
    {
        return Ward::query()
            ->whereIn('id', $wardIds)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function activeVaccines(): SupportCollection
    {
        return Vaccine::query()
            ->where('is_active', true)
            ->orderBy('vaccine_name')
            ->get(['vaccine_id', 'vaccine_name']);
    }

    public function scheduleStatusIds(array $keys): array
    {
        return MasterDataItem::query()
            ->whereIn('key', $keys)
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query) => $query
                ->where('key', 'status')
                ->where('is_active', true))
            ->pluck('id', 'key')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function refreshScheduleStatuses(Carbon $asOf, array $statusIds): int
    {
        $updated = 0;
        $completedStatusId = $statusIds['completed'];

        VaccinationSchedule::query()
            ->where(fn (Builder $query) => $query
                ->whereNull('completed_at')
                ->orWhereNull('status_value_id')
                ->orWhere('status_value_id', '!=', $completedStatusId))
            ->orderBy('schedule_id')
            ->chunkById(250, function (Collection $scheduleChunk) use (
                $asOf,
                $statusIds,
                &$updated
            ): void {
                DB::transaction(function () use (
                    $scheduleChunk,
                    $asOf,
                    $statusIds,
                    &$updated
                ): void {
                    $schedules = VaccinationSchedule::query()
                        ->whereIn('schedule_id', $scheduleChunk->pluck('schedule_id'))
                        ->with(['latestRecord', 'status'])
                        ->lockForUpdate()
                        ->get();

                    $recordsByDose = VaccinationRecord::query()
                        ->whereIn('child_id', $schedules->pluck('child_id')->unique())
                        ->whereIn('vaccine_id', $schedules->pluck('vaccine_id')->unique())
                        ->whereIn('dose_number', $schedules->pluck('dose_number')->unique())
                        ->get([
                            'record_id',
                            'schedule_id',
                            'child_id',
                            'vaccine_id',
                            'dose_number',
                            'administered_at',
                        ])
                        ->groupBy(fn (VaccinationRecord $record): string =>
                            $record->child_id.':'.$record->vaccine_id.':'.$record->dose_number
                        );

                    foreach ($schedules as $schedule) {
                        $doseKey = $schedule->child_id.':'
                            .$schedule->vaccine_id.':'
                            .$schedule->dose_number;
                        $record = $recordsByDose->get($doseKey)?->sortBy('administered_at')->first()
                            ?? $schedule->latestRecord;

                        if (
                            $schedule->completed_at
                            || $schedule->status?->key === 'completed'
                            || $record
                        ) {
                            $statusKey = 'completed';
                            if (! $schedule->completed_at && $record) {
                                $schedule->completed_at = $record->administered_at;
                            }
                        } else {
                            $statusKey = $schedule->calculatedStatusKey($asOf);
                        }

                        if (! $statusKey) {
                            continue;
                        }

                        $statusId = $statusIds[$statusKey];
                        if (
                            (int) $schedule->status_value_id === $statusId
                            && ! $schedule->isDirty('completed_at')
                        ) {
                            continue;
                        }

                        $schedule->status_value_id = $statusId;
                        $schedule->save();
                        $updated++;
                    }
                });
            }, 'schedule_id');

        return $updated;
    }

    public function monitoringCounts(
        SupportCollection $wardIds,
        string $dueThrough
    ): array {
        $baseQuery = $this->scheduleBaseQuery($wardIds);
        $today = today()->toDateString();

        $upcoming = (clone $baseQuery)
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>', $today)
            ->count();

        $dueOverdue = (clone $baseQuery)
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $today)
            ->whereDoesntHave('status', fn (Builder $query) => $query->where('key', 'skipped'))
            ->count();

        $completed = (clone $baseQuery)
            ->whereNotNull('completed_at')
            ->count();

        $manualReview = (clone $baseQuery)
            ->whereNull('completed_at')
            ->where('requires_manual_review', true)
            ->count();

        $defaulter = $this->defaulterScheduleQuery($wardIds)->count();

        return [
            'all' => (clone $baseQuery)->count(),
            'upcoming' => $upcoming,
            'due_overdue' => $dueOverdue,
            'completed' => $completed,
            'manual_review' => $manualReview,
            'defaulter_follow_up' => $defaulter,
            'follow_up' => $this->followUpChildCount($wardIds),
        ];
    }

    public function schedules(
        SupportCollection $wardIds,
        array $filters,
        string $dueThrough,
        int $perPage = 5
    ): LengthAwarePaginator {
        return $this->filteredScheduleQuery($wardIds, $filters, $dueThrough)
            ->with($this->scheduleRelations($wardIds))
            ->orderBy('schedule_id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function exportChunk(
        SupportCollection $wardIds,
        array $filters,
        string $dueThrough,
        int $afterId,
        int $limit
    ): Collection {
        return $this->filteredScheduleQuery($wardIds, $filters, $dueThrough)
            ->with($this->scheduleRelations($wardIds))
            ->where('schedule_id', '>', $afterId)
            ->orderBy('schedule_id')
            ->limit($limit)
            ->get();
    }

    public function findAssignedSchedule(
        int $scheduleId,
        SupportCollection $wardIds
    ): ?VaccinationSchedule {
        return VaccinationSchedule::query()
            ->whereKey($scheduleId)
            ->whereHas(
                'child',
                fn (Builder $query) => $this->scopeChildToVillages($query, $wardIds)
            )
            ->with([
                'child:child_id,full_name,date_of_birth',
                'vaccine:vaccine_id,vaccine_name',
            ])
            ->first();
    }

    public function updateAssignedSchedule(
        int $scheduleId,
        SupportCollection $wardIds,
        array $data
    ): bool {
        return DB::transaction(function () use ($scheduleId, $wardIds, $data): bool {
            $schedule = VaccinationSchedule::query()
                ->whereKey($scheduleId)
                ->whereNull('completed_at')
                ->whereHas(
                    'child',
                    fn (Builder $query) => $this->scopeChildToVillages($query, $wardIds)
                )
                ->lockForUpdate()
                ->first();

            if (! $schedule) {
                return false;
            }

            $schedule->update($data);

            return true;
        });
    }

    private function filteredScheduleQuery(
        SupportCollection $wardIds,
        array $filters,
        string $dueThrough
    ): Builder {
        $today = today()->toDateString();
        $query = $this->scheduleBaseQuery($wardIds)
            ->when($filters['village_id'] !== '', fn (Builder $query) => $query
                ->whereHas('child.guardian', fn (Builder $guardianQuery) => $this->scopeGuardianToVillages(
                    $guardianQuery,
                    collect([(int) $filters['village_id']])
                )))
            ->when($filters['vaccine_id'] !== '', fn (Builder $query) => $query
                ->where('vaccine_id', $filters['vaccine_id']))
            ->when($filters['date_from'] !== '', fn (Builder $query) => $query
                ->whereDate('due_date', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn (Builder $query) => $query
                ->whereDate('due_date', '<=', $filters['date_to']))
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $search = trim($filters['search']);
                $childId = preg_match('/^(?:CH-)?0*(\d+)$/i', $search, $matches)
                    ? (int) $matches[1]
                    : null;

                $query->whereHas('child', function (Builder $childQuery) use ($search, $childId): void {
                    $childQuery->where(function (Builder $matchQuery) use ($search, $childId): void {
                        $matchQuery->where('full_name', 'like', '%'.$search.'%');
                        if ($childId !== null) {
                            $matchQuery->orWhere('child_id', $childId);
                        }
                    });
                });
            });

        if ($filters['tab'] === 'upcoming') {
            $query->whereNull('completed_at')
                ->whereNotNull('due_date')
                ->whereDate('due_date', '>', $today);
        } elseif ($filters['tab'] === 'due-overdue') {
            $query->whereNull('completed_at')
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<=', $today)
                ->whereDoesntHave('status', fn (Builder $statusQuery) => $statusQuery->where('key', 'skipped'));
        } elseif ($filters['tab'] === 'defaulter-follow-up') {
            $query->whereIn(
                'schedule_id',
                $this->defaulterScheduleQuery($wardIds)->select('schedule_id')
            );
        } elseif ($filters['tab'] === 'manual-review') {
            $query->whereNull('completed_at')
                ->where('requires_manual_review', true);
        }

        if ($filters['status'] === 'upcoming') {
            $query->whereNull('completed_at')
                ->whereNotNull('due_date')
                ->whereDate('due_date', '>', $today);
        } elseif ($filters['status'] === 'overdue') {
            $query->whereNull('completed_at')
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<=', $today)
                ->whereDoesntHave('status', fn (Builder $statusQuery) => $statusQuery->where('key', 'skipped'));
        } elseif ($filters['status'] === 'skipped') {
            $query->whereHas('status', fn (Builder $statusQuery) => $statusQuery->where('key', 'skipped'));
        } elseif ($filters['status'] === 'completed') {
            $query->where(fn (Builder $statusQuery) => $statusQuery
                ->whereNotNull('completed_at')
                ->orWhereHas('status', fn (Builder $itemQuery) => $itemQuery->where('key', 'completed')));
        } elseif ($filters['status'] === 'manual-review') {
            $query->whereNull('completed_at')
                ->where('requires_manual_review', true);
        }

        return $query;
    }

    private function scheduleBaseQuery(SupportCollection $wardIds): Builder
    {
        return VaccinationSchedule::query()
            ->whereHas(
                'child',
                fn (Builder $query) => $this->scopeChildToVillages($query, $wardIds)
            )
            ->with(config('eager.models.'.VaccinationSchedule::class.'.eager_load', []));
    }

    private function defaulterScheduleQuery(SupportCollection $wardIds): Builder
    {
        $followUpChildIds = FollowUpLog::query()
            ->whereIn('child_id', $this->assignedChildIds($wardIds))
            ->whereNotNull('next_follow_up_date')
            ->whereDate('next_follow_up_date', '<=', today()->toDateString())
            ->select('child_id');

        return $this->scheduleBaseQuery($wardIds)
            ->whereNull('completed_at')
            ->whereDoesntHave('status', fn (Builder $query) => $query->where('key', 'skipped'))
            ->where(function (Builder $query) use ($followUpChildIds): void {
                $query->where(function (Builder $overdueQuery): void {
                    $overdueQuery->whereNotNull('due_date')
                        ->whereDate('due_date', '<=', today());
                })->orWhereIn('child_id', $followUpChildIds);
            });
    }

    private function followUpChildCount(SupportCollection $wardIds): int
    {
        $overdueChildren = $this->scheduleBaseQuery($wardIds)
            ->whereNull('completed_at')
            ->whereDoesntHave('status', fn (Builder $query) => $query->where('key', 'skipped'))
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', today())
            ->select('child_id');
        $followUpChildren = FollowUpLog::query()
            ->whereIn('child_id', $this->assignedChildIds($wardIds))
            ->whereNotNull('next_follow_up_date')
            ->whereDate('next_follow_up_date', '<=', today()->toDateString())
            ->select('child_id');

        return (int) DB::query()
            ->fromSub($overdueChildren->union($followUpChildren), 'children_to_follow_up')
            ->distinct()
            ->count('child_id');
    }

    private function scheduleRelations(SupportCollection $wardIds): array
    {
        return array_merge(
            config('eager.models.'.VaccinationSchedule::class.'.eager_load', []),
            [
                'child.guardian.ward:id,name',
                'child.guardian.user.userAddresses' => fn (HasMany $query) => $query
                    ->whereIn('ward_id', $wardIds)
                    ->where('is_active', true)
                    ->whereNull('ended_at')
                    ->with('ward:id,name'),
                'vaccine:vaccine_id,vaccine_name',
                'latestRecord',
            ]
        );
    }

    private function scopeChildToVillages(
        Builder $query,
        SupportCollection $wardIds
    ): Builder {
        return $query->whereHas(
            'guardian',
            fn (Builder $guardianQuery) => $this->scopeGuardianToVillages(
                $guardianQuery,
                $wardIds
            )
        );
    }

    private function scopeGuardianToVillages(
        Builder $query,
        SupportCollection $wardIds
    ): Builder {
        return $query->where(function (Builder $locationQuery) use ($wardIds): void {
            $locationQuery
                ->whereIn('ward_id', $wardIds)
                ->orWhereHas('user.userAddresses', fn (Builder $addressQuery) => $addressQuery
                    ->whereIn('ward_id', $wardIds)
                    ->where('is_active', true)
                    ->whereNull('ended_at'));
        });
    }

    private function assignedChildIds(SupportCollection $wardIds): Builder
    {
        return Child::query()
            ->whereHas(
                'guardian',
                fn (Builder $query) => $this->scopeGuardianToVillages($query, $wardIds)
            )
            ->select('children.child_id');
    }
}
