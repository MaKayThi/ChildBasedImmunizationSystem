<?php

namespace App\Contracts;

use App\Models\VaccinationSession;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

interface MyVaccinationSessionInterface extends BaseInterface
{
    public function findSession(int $sessionId): ?VaccinationSession;

    public function activeWardIds(int $userId): Collection;

    public function assignedVillages(Collection $wardIds): Collection;

    public function activeVaccines(): Collection;

    public function getMilestoneAges(): Collection;

    public function getRoutineDoseDefinitions(string $sessionDate, int $milestoneAgeMonths): Collection;

    public function getSessions(Collection $wardIds, array $filters = []): LengthAwarePaginator;

    public function getExportSessions(Collection $wardIds, array $filters = []): \Illuminate\Database\Eloquent\Builder;

    public function getStatistics(Collection $wardIds): array;

    public function getEligibleChildren(
        int $wardId,
        array $vaccineIds,
        string $sessionType,
        ?int $milestoneAgeMonths,
        string $sessionDate
    ): EloquentCollection;

    public function getStatusItem(string $key): ?object;

    public function createSession(array $data, int $userId, array $childIds): VaccinationSession;

    public function updateSession(VaccinationSession $session, array $data, array $childIds): VaccinationSession;

    public function getSessionForView(VaccinationSession $session): VaccinationSession;

    public function getSessionForEdit(VaccinationSession $session): VaccinationSession;

    public function hasProtectedChildren(VaccinationSession $session, array $childIds): bool;
}
