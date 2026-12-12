<?php

namespace App\Contracts;

interface HealthWorkerDashboardInterface extends BaseInterface
{
    public function getDashboardData(int $userId): array;
}
