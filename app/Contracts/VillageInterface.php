<?php

namespace App\Contracts;

use App\Models\Ward;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;

interface VillageInterface extends BaseInterface
{
    public function villagesForIndex(array $filters): LengthAwarePaginator;

    public function townshipsForVillage(): EloquentCollection;

    public function villageStats(): array;

    public function createVillage(array $data): Ward;

    public function villageDetails(Ward $village): Ward;

    public function villagesForExport(array $filters): QueryBuilder;
}
