<?php

namespace App\Contracts;

use App\Models\Child;
use App\Models\ChildRegistration;
use App\Models\Ward;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

interface ChildManagementInterface extends BaseInterface
{
    // Ward assignment
    public function activeWardIds(int $userId): Collection;

    public function assignedWards(Collection $wardIds): EloquentCollection;

    // Gender options
    public function genderOptions(): EloquentCollection;

    public function isActiveGenderOption(int $genderId): bool;

    // Assigned children
    public function assignedChildrenQuery(Collection $wardIds): Builder;

    public function assignedGuardianQuery(
        Builder $query,
        Collection $wardIds
    ): Builder;

    public function childIsAssigned(
        int $childId,
        Collection $wardIds
    ): bool;

    public function findAssignedChild(
        int $childId,
        Collection $wardIds
    ): Child;

    // Health worker child list
    public function childrenForIndex(
        array $filters,
        Collection $wardIds
    ): LengthAwarePaginator;

    // Registration list and statistics
    public function registrationsForIndex(
        array $filters,
        Collection $wardIds
    ): LengthAwarePaginator;

    public function childStats(Collection $wardIds): array;

    // Health worker form options
    public function workerWards(Collection $wardIds): EloquentCollection;

    public function workerVaccines(): EloquentCollection;

    public function townshipsForWards(
        Collection $wardIds
    ): EloquentCollection;

    public function findAssignedWard(
        int $wardId,
        int $townshipId,
        Collection $wardIds
    ): ?Ward;

    // Health worker child persistence
    public function createHealthWorkerChild(
        array $data,
        int $userId,
        int $wardId
    ): Child;

    // Parent registration review
    public function findAssignedRegistration(
        int $registrationId,
        Collection $wardIds
    ): ChildRegistration;

    public function verifyRegistration(
        int $registrationId,
        int $reviewerId,
        array $verifiedDoseDates
    ): Child;

    public function requestCorrection(
        int $registrationId,
        string $correctionNote,
        int $reviewerId
    ): void;

    // Parent child registration
    public function parentRegistrations(
        int $userId
    ): LengthAwarePaginator;

    public function parentFormOptions(): array;

    public function createParentRegistration(
        array $data,
        int $parentUserId,
        array $priorVaccinations
    ): ChildRegistration;

    public function resubmitParentRegistration(
        int $registrationId,
        array $data,
        array $priorVaccinations
    ): bool;
}
