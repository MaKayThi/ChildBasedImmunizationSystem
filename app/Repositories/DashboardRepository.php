<?php

namespace App\Repositories;

use App\Contracts\DashboardInterface;
use App\Models\Child;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\VaccinationRecord;
use App\Models\Vaccine;
use App\Models\VaccineRequest;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;

class DashboardRepository extends BaseRepository implements DashboardInterface
{
    public function __construct()
    {
        parent::__construct('User');
    }

    public function getCbimsStatistics(): array
    {
        $cbimsStats = [];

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
                'value' => Vaccine::query()
                    ->where('is_active', true)
                    ->count(),
                'description' => 'Vaccines available for schedules',
                'icon' => 'syringe',
                'tone' => 'cyan',
            ];
        }

        if (Schema::hasTable('vaccine_requests')) {
            $requestCount = VaccineRequest::query()
                ->whereHas('items')
                ->count();

            $immunizationSummary['vaccine_requests'] =
                VaccineRequest::query()->count();

            $cbimsStats[] = [
                'label' => 'Vaccine requests',
                'value' => $requestCount,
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

        return [
            'cbimsStats' => array_slice($cbimsStats, 0, 4),
            'immunizationSummary' => $immunizationSummary,
        ];
    }

    public function getUserStatistics(): array
    {
        $userCounts = User::query()
            ->selectRaw(
                'COUNT(*) AS total, SUM(CASE WHEN email_verified_at IS NOT NULL THEN 1 ELSE 0 END) AS verified'
            )
            ->first();

        return [
            'total' => (int) $userCounts->total,
            'verified' => (int) $userCounts->verified,
            'pending' => (int) $userCounts->total - (int) $userCounts->verified,
        ];
    }

    public function getRoleCount(): int
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->count();
    }

    public function getPermissionCount(): int
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->count();
    }

    public function getRecentUsers(int $limit = 6): Collection
    {
        return User::query()
            ->latest()
            ->limit($limit)
            ->get([
                'id',
                'first_name',
                'middle_name',
                'last_name',
                'email',
                'email_verified_at',
                'created_at',
            ]);
    }
}