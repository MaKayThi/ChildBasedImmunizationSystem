<?php

namespace App\Contracts;
use Illuminate\Database\Eloquent\Collection;

interface DashboardInterface extends BaseInterface
{
    public function getCbimsStatistics(): array;

    public function getRecentUsers(int $limit = 6): Collection;
}
