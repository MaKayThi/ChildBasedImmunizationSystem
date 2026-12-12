<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Support\AdminDashboardAccess;
use App\Support\ParentPortalAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    protected DashboardService $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;

        parent::__construct($dashboardService);
    }

    public function __invoke(): View|RedirectResponse
    {
        $user = request()->user();
        $activeRole = request()->attributes->get('activeRole');

        // Generic dashboard access
        if (request()->routeIs('dashboard')) {
            return redirect()->to(
                AdminDashboardAccess::dashboardUrlFor($user)
            );
        }

        // Health Worker dashboard
        if ($activeRole && Str::slug($activeRole->name) === 'health-worker') {
            return app(HealthWorkerDashboardController::class)($user);
        }

        // Parent dashboard
        if ($activeRole && ParentPortalAccess::isParentRole($activeRole)) {
            return redirect()->route('parent.dashboard');
        }

        // Admin dashboard statistics
        $stats = [];
        $accountStatus = null;

        $cbimsData = $this->dashboardService->getCbimsStatistics();

        if ($user->can('manage users')) {
            $userStatistics = $this->dashboardService->getUserStatistics();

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

        if ($user->can('manage roles')) {
            $stats[] = [
                'label' => 'Roles',
                'value' => $this->dashboardService->getRoleCount(),
                'description' => 'Configured access roles',
                'icon' => 'shield',
                'tone' => 'amber',
            ];
        }

        if ($user->can('manage permissions')) {
            $stats[] = [
                'label' => 'Permissions',
                'value' => $this->dashboardService->getPermissionCount(),
                'description' => 'Available access rules',
                'icon' => 'key-round',
                'tone' => 'violet',
            ];
        }

        return view('dashboard', [
            'canManageUsers' => $user->can('manage users'),
            'activeRole' => $activeRole,
            'accountStatus' => $accountStatus,
            'cbimsStats' => $cbimsData['cbimsStats'],
            'immunizationSummary' => $cbimsData['immunizationSummary'],
            'recentUsers' => $user->can('manage users')
                ? $this->dashboardService->getRecentUsers(6)
                : collect(),
            'stats' => $stats,
        ]);
    }
}