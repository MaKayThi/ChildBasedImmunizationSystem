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
        return [
            'registered_children' => Schema::hasTable('children')
                ? Child::query()->count()
                : null,
            'active_villages' => Schema::hasTable('wards')
                ? Ward::query()->count()
                : null,
            'active_vaccines' => Schema::hasTable('vaccines')
                ? Vaccine::query()->where('is_active', true)->count()
                : null,
            'vaccine_requests_with_items' => Schema::hasTable('vaccine_requests')
                ? VaccineRequest::query()->whereHas('items')->count()
                : null,
            'total_vaccine_requests' => Schema::hasTable('vaccine_requests')
                ? VaccineRequest::query()->count()
                : 0,
            'completed_doses' => Schema::hasTable('vaccination_records')
                ? VaccinationRecord::query()->count()
                : null,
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