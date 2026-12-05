<?php

namespace App\Http\Controllers\Web;

use App\Models\Child;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\VaccinationRecord;
use App\Models\Vaccine;
use App\Models\VaccineRequest;
use App\Models\Ward;
use App\Support\AdminDashboardAccess;
use App\Support\ParentPortalAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DashboardController
{
    public function __invoke(): View|RedirectResponse
    {
        $user = request()->user();
        $activeRole = request()->attributes->get('activeRole');

        if (request()->routeIs('dashboard')) {
            return redirect()->to(AdminDashboardAccess::dashboardUrlFor($user));
        }

        if ($activeRole && Str::slug($activeRole->name) === 'health-worker') {
            return app(HealthWorkerDashboardController::class)($user);
        }

        if ($activeRole && ParentPortalAccess::isParentRole($activeRole)) {
            return redirect()->route('parent.dashboard');
        }

        $stats = [];
        $accountStatus = null;
        $cbimsStats = [];
        $recentVaccineRequests = collect();
        $immunizationSummary = [
            'completed_doses' => 0,
            'vaccine_requests' => 0,
            'registered_children' => 0,
        ];

        if (Schema::hasTable('children')) {
            $childCount = Child::query()->count();
            $immunizationSummary['registered_children'] = $childCount;
            $cbimsStats[] = [
                'label' => 'Registered children',
                'value' => $childCount,
                'description' => 'Children registered in CBIMS',
                'icon' => 'users-round',
                'tone' => 'sky',
            ];
        }

        if (Schema::hasTable('wards')) {
            $cbimsStats[] = [
                'label' => 'Active villages',
                'value' => Ward::query()->count(),
                'description' => 'Wards and villages under coverage',
                'icon' => 'map-pin',
                'tone' => 'emerald',
            ];
        }

        if (Schema::hasTable('vaccines')) {
            $cbimsStats[] = [
                'label' => 'Active vaccines',
                'value' => Vaccine::query()->where('is_active', true)->count(),
                'description' => 'Vaccines available for schedules',
                'icon' => 'syringe',
                'tone' => 'cyan',
            ];
        }

        if (Schema::hasTable('vaccine_requests')) {
            $pendingCount = VaccineRequest::query()
                ->whereHas('items')
                ->count();
            $immunizationSummary['vaccine_requests'] = VaccineRequest::query()->count();
            $cbimsStats[] = [
                'label' => 'Vaccine requests',
                'value' => $pendingCount,
                'description' => 'Total vaccine stock requests',
                'icon' => 'clipboard-list',
                'tone' => 'amber',
            ];
        }

        if (Schema::hasTable('vaccination_records')) {
            $administeredCount = VaccinationRecord::query()->count();
            $immunizationSummary['completed_doses'] = $administeredCount;
            $cbimsStats[] = [
                'label' => 'Vaccinations',
                'value' => $administeredCount,
                'description' => 'Completed vaccination records',
                'icon' => 'calendar-check',
                'tone' => 'violet',
            ];
        }

        if ($user->can('manage users')) {
            $userCounts = User::query()
                ->selectRaw('COUNT(*) AS total, SUM(CASE WHEN email_verified_at IS NOT NULL THEN 1 ELSE 0 END) AS verified')
                ->first();
            $stats[] = ['label' => 'Total users', 'value' => $userCounts->total, 'description' => 'All registered workspace accounts', 'icon' => 'users-round', 'tone' => 'indigo'];
            $stats[] = ['label' => 'Verified accounts', 'value' => $userCounts->verified, 'description' => 'Accounts with verified email addresses', 'icon' => 'check-circle', 'tone' => 'emerald'];
            $accountStatus = [
                'verified' => (int) $userCounts->verified,
                'pending' => (int) $userCounts->total - (int) $userCounts->verified,
            ];
        }

        if ($user->can('manage roles')) {
            $stats[] = ['label' => 'Roles', 'value' => Role::query()->where('guard_name', 'web')->count(), 'description' => 'Configured access roles', 'icon' => 'shield', 'tone' => 'amber'];
        }

        if ($user->can('manage permissions')) {
            $stats[] = ['label' => 'Permissions', 'value' => Permission::query()->where('guard_name', 'web')->count(), 'description' => 'Available access rules', 'icon' => 'key-round', 'tone' => 'violet'];
        }

        return view('dashboard', [
            'canManageUsers' => $user->can('manage users'),
            'activeRole' => $activeRole,
            'accountStatus' => $accountStatus,
            'cbimsStats' => array_slice($cbimsStats, 0, 4),
            'immunizationSummary' => $immunizationSummary,
            'recentUsers' => $user->can('manage users')
                ? User::query()->latest()->limit(6)->get(['id', 'first_name', 'middle_name', 'last_name', 'email', 'created_at'])
                : collect(),
            'stats' => $stats,
        ]);
    }
}
