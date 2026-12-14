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

        if ($counts['completed_doses'] !== null) {
            $cbimsStats[] = [
                'label' => 'Vaccinations',
                'value' => $counts['completed_doses'],
                'description' => 'Completed vaccination records',
                'icon' => 'calendar-check',
                'tone' => 'violet',
            ];
        }

        return [
            'cbimsStats' => array_slice($cbimsStats, 0, 4),
            'immunizationSummary' => [
                'completed_doses' => $counts['completed_doses'] ?? 0,
                'vaccine_requests' => $counts['total_vaccine_requests'] ?? 0,
                'registered_children' => $counts['registered_children'] ?? 0,
            ],
        ];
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

    public function getDashboardData(
        bool $canManageUsers,
        bool $canManageRoles,
        bool $canManagePermissions
    ): array {
        $stats = [];
        $accountStatus = null;

        if ($canManageUsers) {
            $userStatistics = $this->getUserStatistics();
            $stats[] = [
                'label' => 'Total users',
                'value' => $userStatistics['total'],
                'description' => 'All registered workspace accounts',
                'icon' => 'users-round',
                'tone' => 'indigo',
            ];
            $stats[] = [
                'label' => 'Verified accounts',
                'value' => $userStatistics['verified'],
                'description' => 'Accounts with verified email addresses',
                'icon' => 'check-circle',
                'tone' => 'emerald',
            ];
            $accountStatus = [
                'verified' => $userStatistics['verified'],
                'pending' => $userStatistics['pending'],
            ];
        }

        if ($canManageRoles) {
            $stats[] = [
                'label' => 'Roles',
                'value' => $this->getRoleCount(),
                'description' => 'Configured access roles',
                'icon' => 'shield',
                'tone' => 'amber',
            ];
        }

        if ($canManagePermissions) {
            $stats[] = [
                'label' => 'Permissions',
                'value' => $this->getPermissionCount(),
                'description' => 'Available access rules',
                'icon' => 'key-round',
                'tone' => 'violet',
            ];
        }

        $cbimsData = $this->getCbimsStatistics();

        return [
            'stats' => $stats,
            'accountStatus' => $accountStatus,
            'cbimsStats' => $cbimsData['cbimsStats'],
            'immunizationSummary' => $cbimsData['immunizationSummary'],
            'recentUsers' => $canManageUsers ? $this->getRecentUsers(6) : collect(),
        ];
    }
}