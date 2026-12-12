<?php

namespace App\Services;

use App\Contracts\DashboardInterface;

class DashboardService extends Common
{
    protected DashboardInterface $dashboardRepository;

    public function __construct(DashboardInterface $repository)
    {
        parent::__construct($repository);

        $this->dashboardRepository = $repository;
    }

    public function getCbimsStatistics(): array
    {
        return $this->dashboardRepository->getCbimsStatistics();
    }

    public function getUserStatistics(): array
    {
        return $this->dashboardRepository->getUserStatistics();
    }

    public function getRoleCount(): int
    {
        return $this->dashboardRepository->getRoleCount();
    }

    public function getPermissionCount(): int
    {
        return $this->dashboardRepository->getPermissionCount();
    }

    public function getRecentUsers(int $limit = 6)
    {
        return $this->dashboardRepository->getRecentUsers($limit);
    }
}