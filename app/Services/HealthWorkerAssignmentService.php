<?php

namespace App\Services;

use App\Models\HealthWorkerAssignment;
use App\Models\User;
use App\Repositories\HealthWorkerAssignmentRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class HealthWorkerAssignmentService
{
    public function __construct(private HealthWorkerAssignmentRepository $repository) {}

    public function paginateWorkers(array $filters): LengthAwarePaginator
    {
        return $this->repository->paginateWorkers($filters);
    }

    public function workersForExport(array $filters): Collection
    {
        return $this->repository->workersForExport($filters);
    }

    public function summary(): array
    {
        return $this->repository->summary();
    }

    public function healthWorkers(): Collection
    {
        return $this->repository->healthWorkers();
    }

    public function assignedVillages(): Collection
    {
        return $this->repository->assignedVillages();
    }

    public function townships(): Collection
    {
        return $this->repository->townships();
    }

    public function hasHealthWorkerRole(): bool
    {
        return $this->repository->healthWorkerRoleExists();
    }

    public function findHealthWorkerOrFail(int $id): User
    {
        return $this->repository->findHealthWorker($id) ?? abort(404);
    }

    public function assign(array $data, User $assignedBy): HealthWorkerAssignment
    {
        $worker = $this->repository->findHealthWorker((int) $data['health_worker_id']);

        if (! $worker || ! $worker->is_active) {
            throw ValidationException::withMessages([
                'health_worker_id' => 'Choose an active user with the Health Worker role.',
            ]);
        }

        if ($worker->activeHealthWorkerAssignments()
            ->where('ward_id', $data['ward_id'])
            ->exists()) {
            throw ValidationException::withMessages([
                'ward_id' => 'This health worker is already assigned to the selected village.',
            ]);
        }

        return $this->repository->assign($data, $assignedBy);
    }
}
