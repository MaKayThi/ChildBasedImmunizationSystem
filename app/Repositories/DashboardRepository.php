<?php

namespace App\Repositories;

use App\Contracts\DashboardInterface;
use App\Models\Child;
use App\Models\User;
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
        ];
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