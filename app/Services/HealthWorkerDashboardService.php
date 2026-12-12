<?php

namespace App\Services;

use App\Contracts\HealthWorkerDashboardInterface;

class HealthWorkerDashboardService extends Common
{
    private HealthWorkerDashboardInterface $dashboardRepository;

    public function __construct(HealthWorkerDashboardInterface $repository)
    {
        $this->dashboardRepository = $repository;

        parent::__construct($repository);
    }

    public function getDashboardData(int $userId): array
    {
        return $this->dashboardRepository->getDashboardData($userId);
    }
}