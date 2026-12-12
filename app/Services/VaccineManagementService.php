<?php

namespace App\Services;

use App\Contracts\VaccineManagementInterface;
use App\Models\VaccineStockBatch;
use Illuminate\Database\Eloquent\Collection;

class VaccineManagementService extends Common
{
    private VaccineManagementInterface $vaccineRepository;

    public function __construct(VaccineManagementInterface $repository)
    {
        parent::__construct($repository);

        $this->vaccineRepository = $repository;
    }

    public function activeVaccines(): Collection
    {
        return $this->vaccineRepository->activeVaccines();
    }

    public function createStockBatch(array $data): VaccineStockBatch
    {
        return $this->vaccineRepository->createStockBatch($data);
    }

    public function inventoryData(array $filters): array
    {
        return $this->vaccineRepository->inventoryData($filters);
    }
}
