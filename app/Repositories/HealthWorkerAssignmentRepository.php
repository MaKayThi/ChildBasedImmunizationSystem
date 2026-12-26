<?php

namespace App\Repositories;

use App\Contracts\HealthWorkerAssignmentInterface;
use App\Models\HealthWorkerAssignment;
use App\Models\Role;
use App\Models\Township;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HealthWorkerAssignmentRepository extends BaseRepository implements HealthWorkerAssignmentInterface
{
    public function __construct()
    {
        parent::__construct('HealthWorkerAssignment');
    }

    public function paginateWorkers(array $filters): LengthAwarePaginator
    {
        return $this->filteredWorkersQuery($filters)
            ->paginate(12)
            ->withQueryString();
    }

    public function workersForExport(array $filters): Collection
    {
        return $this->filteredWorkersQuery($filters)->get();
    }

    private function filteredWorkersQuery(array $filters): Builder
    {
        $query = $this->healthWorkersQuery()
            ->with('activeHealthWorkerAssignments.ward');
            

        if (! empty($filters['search'])) {
            $term = trim($filters['search']);
            $workerId = preg_match('/^HW-0*(\d+)$/i', $term, $matches)
                ? (int) $matches[1]
                : null;

            $query->where(function (Builder $query) use ($term, $workerId): void {
                $query->where('first_name', 'like', "%{$term}%")
                    ->orWhere('middle_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");

                if ($workerId !== null) {
                    $query->orWhere('users.id', $workerId);
                }
            });
        }

        if (! empty($filters['status'])) {
            $query->where('is_active', $filters['status'] === 'active');
        }

        if (! empty($filters['ward_id'])) {
            $query->whereHas('activeHealthWorkerAssignments', fn (Builder $assignments) => $assignments
                ->where('ward_id', $filters['ward_id']));
        }

        return $query
            ->orderBy('last_name')
            ->orderBy('first_name');
    }

    public function summary(): array
    {
        $workers = $this->healthWorkersQuery();
        $workerIds = (clone $workers)->select('users.id');

        return [
            'total' => (clone $workers)->count(),
            'active' => (clone $workers)->where('users.is_active', true)->count(),
            'inactive' => (clone $workers)->where('users.is_active', false)->count(),
            'assigned_villages' => HealthWorkerAssignment::query()
                ->where('is_active', true)
                ->whereNull('ended_at')
                ->whereIn('health_worker_id', $workerIds)
                ->distinct()
                ->count('ward_id'),
        ];
    }

    public function healthWorkers(): Collection
    {
        return $this->healthWorkersQuery()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['users.id', 'users.first_name', 'users.middle_name', 'users.last_name', 'users.phone', 'users.is_active']);
    }

    public function routineAssignmentsForWards(array $wardIds): Collection
    {
        return HealthWorkerAssignment::query()
            ->with(config('eager.models.' . HealthWorkerAssignment::class . '.eager_load', []))
            ->whereIn('ward_id', $wardIds)
            ->where('is_active', true)
            ->whereNull('ended_at')
            ->orderByDesc('assigned_at')
            ->orderByDesc('id')
            ->get(['id', 'ward_id', 'health_worker_id', 'assigned_at']);
    }

    public function assignedVillages(): Collection
    {
        return Ward::query()
            ->whereHas('healthWorkerAssignments', fn (Builder $assignments) => $assignments
                ->where('is_active', true)
                ->whereNull('ended_at'))
            ->with(config('eager.models.' . Ward::class . '.eager_load', []))
            ->orderBy('name')
            ->get(['id', 'township_id', 'name']);
    }

    public function townships(): Collection
    {
        return Township::query()
        ->with(config('eager.models.' . Township::class . '.eager_load', []))
        ->orderBy('name')
        ->get();
    }

  public function findHealthWorker(int $id): ?User
    {
        return $this->healthWorkersQuery()
        ->with([
            'healthWorkerAssignments' => fn (HasMany $assignments) => $assignments
                ->with($this->getEagerLoads())
                ->latest('assigned_at'),
        ])
        ->find($id);
    }

    public function assign(array $data, User $assignedBy): HealthWorkerAssignment
    {
        return DB::transaction(fn (): HealthWorkerAssignment => HealthWorkerAssignment::query()->updateOrCreate(
            [
                'health_worker_id' => $data['health_worker_id'],
                'ward_id' => $data['ward_id'],
            ],
            [
                'assigned_by_user_id' => $assignedBy->getKey(),
                'assigned_at' => $data['assigned_at'],
                'ended_at' => null,
                'is_active' => true,
            ]
        ));
    }

    public function healthWorkerRoleExists(): bool
    {
        return $this->healthWorkerRoleIds() !== [];
    }

    private function healthWorkersQuery(): Builder
    {
        $roleIds = $this->healthWorkerRoleIds();

        return User::query()->whereHas('roles', fn (Builder $roles) => $roles
            ->where('roles.guard_name', 'web')
            ->whereIn('roles.id', $roleIds));
    }

    private function healthWorkerRoleIds(): array
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name'])
            ->filter(fn (Role $role): bool => Str::slug($role->name) === 'health-worker')
            ->modelKeys();
    }
}
