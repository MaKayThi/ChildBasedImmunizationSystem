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
        $dashboardData = $this->dashboardService->getDashboardData(
            $user->can('manage users'),
            $user->can('manage roles'),
            $user->can('manage permissions')
        );

        return view('dashboard', [
            'canManageUsers' => $user->can('manage users'),
            'activeRole' => $activeRole,
            'accountStatus' => $dashboardData['accountStatus'],
            'cbimsStats' => $dashboardData['cbimsStats'],
            'immunizationSummary' => $dashboardData['immunizationSummary'],
            'recentUsers' => $dashboardData['recentUsers'],
            'stats' => $dashboardData['stats'],
        ]);
    }
}