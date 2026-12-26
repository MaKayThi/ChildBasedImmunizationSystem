<?php

namespace App\Contracts;

use App\Models\HealthWorkerAssignment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface HealthWorkerAssignmentInterface extends BaseInterface
{
    public function paginateWorkers(array $filters): LengthAwarePaginator;

    public function workersForExport(array $filters): Collection;

    public function summary(): array;

    public function healthWorkers(): Collection;

    public function routineAssignmentsForWards(array $wardIds): Collection;

    public function assignedVillages(): Collection;

    public function townships(): Collection;

    public function findHealthWorker(int $id): ?User;

    public function assign(array $data, User $assignedBy): HealthWorkerAssignment;

    public function healthWorkerRoleExists(): bool;
}
