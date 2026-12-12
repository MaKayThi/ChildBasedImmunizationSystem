<?php

namespace App\Contracts;

use App\Models\VaccineStockBatch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface VaccineManagementInterface extends BaseInterface
{
    public function activeVaccines(): Collection;

    public function createStockBatch(array $data): VaccineStockBatch;

    public function inventoryData(array $filters): array;
}
