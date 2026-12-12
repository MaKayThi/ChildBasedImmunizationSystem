<?php

namespace App\Services;

use App\Contracts\VillageInterface;
use App\Models\Ward;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;

class VillageService extends Common
{
    private VillageInterface $villageRepository;

    public function __construct(VillageInterface $repository)
    {
        parent::__construct($repository);

        $this->villageRepository = $repository;
    }

    public function villagesForIndex(array $filters): LengthAwarePaginator
    {
        return $this->villageRepository->villagesForIndex($filters);
    }

    public function townshipsForVillage(): EloquentCollection
    {
        return $this->villageRepository->townshipsForVillage();
    }

    public function villageStats(): array
    {
        return $this->villageRepository->villageStats();
    }

    public function createVillage(array $data): Ward
    {
        return $this->villageRepository->createVillage($data);
    }

    public function villageDetails(Ward $village): Ward
    {
        return $this->villageRepository->villageDetails($village);
    }

    public function villagesForExport(array $filters): QueryBuilder
    {
        return $this->villageRepository->villagesForExport($filters);
    }
}
