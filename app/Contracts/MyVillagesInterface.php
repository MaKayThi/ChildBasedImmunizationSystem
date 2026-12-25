<?php

namespace App\Contracts;

use App\Models\Ward;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface MyVillagesInterface extends BaseInterface
{
    public function activeWardIds(int $userId): Collection;

    public function assignedWards(int $userId): Collection;

    public function summary(int $userId): array;

    public function paginateVillages(int $userId, array $filters): LengthAwarePaginator;

    public function villagesForExport(int $userId, array $filters): Collection;

    public function findAssignedVillage(int $userId, int $wardId): ?object;

    public function findAssignedWard(int $userId, int $wardId): ?Ward;

    public function childrenInVillage(int $userId, int $wardId): LengthAwarePaginator;

    public function upcomingSessions(int $userId, int $wardId): Collection;
}
