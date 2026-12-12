<?php

namespace App\Services;

use App\Contracts\MyVillagesInterface;
use App\Models\Ward;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class MyVillagesService extends Common
{
    private MyVillagesInterface $myVillagesRepository;

    public function __construct(MyVillagesInterface $repository)
    {
        $this->myVillagesRepository = $repository;

        parent::__construct($repository);
    }

    public function activeWardIds(int $userId): Collection
    {
        return $this->myVillagesRepository->activeWardIds($userId);
    }

    public function assignedWards(int $userId): Collection
    {
        return $this->myVillagesRepository->assignedWards($userId);
    }

    public function summary(int $userId): array
    {
        return $this->myVillagesRepository->summary($userId);
    }

    public function paginateVillages(
        int $userId,
        array $filters
    ): LengthAwarePaginator {
        return $this->myVillagesRepository->paginateVillages($userId, $filters);
    }

    public function villagesForExport(
        int $userId,
        array $filters
    ): Collection {
        return $this->myVillagesRepository->villagesForExport($userId, $filters);
    }

    public function findAssignedVillage(int $userId, int $wardId): ?object
    {
        return $this->myVillagesRepository->findAssignedVillage($userId, $wardId);
    }

    public function findAssignedWard(int $userId, int $wardId): ?Ward
    {
        return $this->myVillagesRepository->findAssignedWard($userId, $wardId);
    }

    public function upcomingSessions(int $userId, int $wardId): Collection
    {
        return $this->myVillagesRepository->upcomingSessions($userId, $wardId);
    }
}
