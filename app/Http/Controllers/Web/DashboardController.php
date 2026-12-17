<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Services\ImmunizationMonitoringService;
use App\Support\AdminDashboardAccess;
use App\Support\ParentPortalAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    protected DashboardService $dashboardService;
    protected ImmunizationMonitoringService $monitoringService;

    public function __construct(
        DashboardService $dashboardService,
        ImmunizationMonitoringService $monitoringService
    ) {
        $this->dashboardService = $dashboardService;
        $this->monitoringService = $monitoringService;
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
            return redirect()->route('home');
        }

        // Admin dashboard statistics
        $canManageUsers = $user->can('manage users');
        $canViewMonitoring = $user->can('manage master data');
        $dashboardData = $this->dashboardService->getDashboardData($canManageUsers);
        $operationalOverview = $canViewMonitoring
            ? $this->monitoringService->operationalOverview()
            : [];

        return view('dashboard', [
            'canManageUsers' => $canManageUsers,
            'canViewMonitoring' => $canViewMonitoring,
            'activeRole' => $activeRole,
            'cbimsStats' => $dashboardData['cbimsStats'],
            'recentUsers' => $dashboardData['recentUsers'],
            ...$operationalOverview,
        ]);
    }
}