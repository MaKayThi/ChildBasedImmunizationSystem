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
        $counts = $this->dashboardRepository->getCbimsStatistics();
        $cbimsStats = [];

        if ($counts['registered_children'] !== null) {
            $cbimsStats[] = [
                'label' => 'Registered children',
                'value' => $counts['registered_children'],
                'description' => 'Children registered in CBIMS',
                'icon' => 'users-round',
                'tone' => 'sky',
            ];
        }

        if ($counts['active_villages'] !== null) {
            $cbimsStats[] = [
                'label' => 'Active villages',
                'value' => $counts['active_villages'],
                'description' => 'Wards and villages under coverage',
                'icon' => 'map-pin',
                'tone' => 'emerald',
            ];
        }

        if ($counts['active_vaccines'] !== null) {
            $cbimsStats[] = [
                'label' => 'Active vaccines',
                'value' => $counts['active_vaccines'],
                'description' => 'Vaccines available for schedules',
                'icon' => 'syringe',
                'tone' => 'cyan',
            ];
        }

        if ($counts['vaccine_requests_with_items'] !== null) {
            $cbimsStats[] = [
                'label' => 'Vaccine requests',
                'value' => $counts['vaccine_requests_with_items'],
                'description' => 'Total vaccine stock requests',
                'icon' => 'clipboard-list',
                'tone' => 'amber',
            ];
        }

        return array_slice($cbimsStats, 0, 4);
    }

    public function getRecentUsers(int $limit = 6)
    {
        return $this->dashboardRepository->getRecentUsers($limit);
    }

    public function getDashboardData(bool $canManageUsers): array
    {
        $cbimsData = $this->getCbimsStatistics();

        return [
            'cbimsStats' => $cbimsData,
            'recentUsers' => $canManageUsers ? $this->getRecentUsers(6) : collect(),
        ];
    }
}