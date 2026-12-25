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
        /** @var LengthAwarePaginator $villages */
        $villages = $this->myVillagesRepository->paginateVillages($userId, $filters);

        $villages->getCollection()->transform(
            fn (object $village): object => $this->addCoverage($village)
        );

        return $villages;
    }

    public function villagesForExport(
        int $userId,
        array $filters
    ): Collection {
        return $this->myVillagesRepository
            ->villagesForExport($userId, $filters)
            ->map(fn (object $village): object => $this->addCoverage($village));
    }

    public function findAssignedVillage(int $userId, int $wardId): ?object
    {
        $village = $this->myVillagesRepository->findAssignedVillage($userId, $wardId);

        return $village ? $this->addCoverage($village) : null;
    }

    public function findAssignedWard(int $userId, int $wardId): ?Ward
    {
        return $this->myVillagesRepository->findAssignedWard($userId, $wardId);
    }

    public function childrenInVillage(int $userId, int $wardId): LengthAwarePaginator
    {
        return $this->myVillagesRepository->childrenInVillage($userId, $wardId);
    }

    public function upcomingSessions(int $userId, int $wardId): Collection
    {
        return $this->myVillagesRepository->upcomingSessions($userId, $wardId);
    }

    private function addCoverage(object $village): object
    {
        $village->households = (int) $village->households;
        $village->children_count = (int) $village->children_count;
        $village->vaccinated_children = (int) $village->vaccinated_children;
        $village->eligible_children = (int) $village->eligible_children;
        $village->up_to_date_children = (int) $village->up_to_date_children;
        $village->due_children = (int) $village->due_children;
        $village->upcoming_sessions = (int) $village->upcoming_sessions;

        $village->up_to_date_percent = $village->eligible_children > 0
            ? (int) round(
                $village->up_to_date_children / $village->eligible_children * 100
            )
            : 0;

        return $village;
    }
}
