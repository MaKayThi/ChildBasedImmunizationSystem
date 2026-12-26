<?php

namespace App\Services;

use App\Models\HealthWorkerAssignment;
use App\Models\User;
use App\Contracts\HealthWorkerAssignmentInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class HealthWorkerAssignmentService extends Common
{
    protected HealthWorkerAssignmentInterface $assignmentRepository;

    public function __construct(HealthWorkerAssignmentInterface $repository)
    {
        parent::__construct($repository);

        $this->assignmentRepository = $repository;
    }

    public function paginateWorkers(array $filters): LengthAwarePaginator
    {
        return $this->assignmentRepository->paginateWorkers($filters);
    }

    public function workersForExport(array $filters): Collection
    {
        return $this->assignmentRepository->workersForExport($filters);
    }

    public function summary(): array
    {
        return $this->assignmentRepository->summary();
    }

    public function healthWorkers(): Collection
    {
        return $this->assignmentRepository->healthWorkers();
    }

    public function routineAssignmentsForWards(array $wardIds): Collection
    {
        return $this->assignmentRepository->routineAssignmentsForWards($wardIds);
    }

    public function assignedVillages(): Collection
    {
        return $this->assignmentRepository->assignedVillages();
    }

    public function townships(): Collection
    {
        return $this->assignmentRepository->townships();
    }

    public function hasHealthWorkerRole(): bool
    {
        return $this->assignmentRepository->healthWorkerRoleExists();
    }

    public function findHealthWorkerOrFail(int $id): User
    {
        return $this->assignmentRepository->findHealthWorker($id) ?? abort(404);
    }

    public function setHealthWorkerActive(int $id, bool $isActive): User
    {
        $worker = $this->findHealthWorkerOrFail($id);
        $worker->update(['is_active' => $isActive]);

        return $worker;
    }

    public function assign(array $data, User $assignedBy): HealthWorkerAssignment
    {
        $worker = $this->assignmentRepository->findHealthWorker(
            (int) $data['health_worker_id']
        );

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

        return $this->assignmentRepository->assign($data, $assignedBy);
    }
}
