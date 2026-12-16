<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface VaccinationRecordInterface extends BaseInterface
{
    public function activeWardIds(int $userId): Collection;

    public function getAssignedVillages(Collection $wardIds): Collection;

    public function getCreateFormData(Collection $wardIds): array;

    public function childIsAssigned(int $childId, Collection $wardIds): bool;

    public function assignedVillageIdForChild(int $childId, Collection $wardIds): ?int;

    public function assignedSessionVillageId(int $sessionId, Collection $wardIds): ?int;

    public function getRecords( Collection $wardIds, array $filters = []): LengthAwarePaginator;

    public function getRecordStats(Collection $wardIds): array;

    public function getExportRecords( Collection $wardIds, array $filters = [] ): Collection;

    public function vaccinationRecordExists(int $childId, int $vaccineId,int $doseNumber): bool;

    public function createVaccinationRecord(array $data): Model;

    public function completeMatchingSchedule(int $childId,int $vaccineId, int $doseNumber): ?int;

    public function vaccineHasAvailableStock(int $vaccineId): bool;

    public function storeVaccinationRecord(array $data, int $userId): Model;
}
