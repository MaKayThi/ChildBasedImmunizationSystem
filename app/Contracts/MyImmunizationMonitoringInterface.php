<?php

namespace App\Contracts;

use App\Models\VaccinationSchedule;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as SupportCollection;

interface MyImmunizationMonitoringInterface extends BaseInterface
{
    public function activeWardIds(int $userId): SupportCollection;

    public function assignedVillages(SupportCollection $wardIds): SupportCollection;

    public function activeVaccines(): SupportCollection;

    public function scheduleStatusIds(array $keys): array;

    public function refreshScheduleStatuses(Carbon $asOf, array $statusIds): int;

    public function monitoringCounts(SupportCollection $wardIds, string $dueThrough): array;

    public function schedules(
        SupportCollection $wardIds,
        array $filters,
        string $dueThrough,
        int $perPage = 5
    ): LengthAwarePaginator;

    public function exportChunk(
        SupportCollection $wardIds,
        array $filters,
        string $dueThrough,
        int $afterId,
        int $limit
    ): Collection;

    public function findAssignedSchedule(
        int $scheduleId,
        SupportCollection $wardIds
    ): ?VaccinationSchedule;

    public function updateAssignedSchedule(
        int $scheduleId,
        SupportCollection $wardIds,
        array $data
    ): bool;
}
