<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\HealthWorkerDashboardService;
use Illuminate\View\View;

class HealthWorkerDashboardController extends Controller
{
    private HealthWorkerDashboardService $dashboardService;

    public function __construct(HealthWorkerDashboardService $service)
    {
        $this->dashboardService = $service;

        parent::__construct($service);
    }

    public function __invoke(User $user): View
    {
        $dashboardData = $this->dashboardService->getDashboardData(
            $user->getKey()
        );

        return view('health-workers.dashboard', $dashboardData);
    }
}