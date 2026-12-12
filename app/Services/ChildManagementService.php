<?php

namespace App\Services;

use App\Models\Child;
use App\Models\ChildRegistration;
use App\Contracts\ChildManagementInterface;
use App\Models\ImmunizationGuideline;
use App\Models\MasterDataItem;
use App\Models\VaccinationSchedule;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChildManagementService extends Common
{
    private ChildManagementInterface $childRepository;

    public function __construct(ChildManagementInterface $repository)
    {
        parent::__construct($repository);

        $this->childRepository = $repository;
    }

    /*
    |--------------------------------------------------------------------------
    | Child Management Queries
    |--------------------------------------------------------------------------
    */

    public function activeWardIds(int $userId): Collection
    {
        return $this->childRepository->activeWardIds($userId);
    }

    public function assignedWards(Collection $wardIds): EloquentCollection
    {
        return $this->childRepository->assignedWards($wardIds);
    }

    public function genderOptions(): EloquentCollection
    {
        return $this->childRepository->genderOptions();
    }

    public function isActiveGenderOption(int $genderId): bool
    {
        return $this->childRepository->isActiveGenderOption($genderId);
    }

    public function childrenForIndex(
        array $filters,
        Collection $wardIds
    ): LengthAwarePaginator {
        return $this->childRepository->childrenForIndex(
            $filters,
            $wardIds
        );
    }

    public function registrationsForIndex(
        array $filters,
        Collection $wardIds
    ): LengthAwarePaginator {
        return $this->childRepository->registrationsForIndex(
            $filters,
            $wardIds
        );
    }

    public function childStats(Collection $wardIds): array
    {
        return $this->childRepository->childStats($wardIds);
    }

    public function workerWards(Collection $wardIds): EloquentCollection
    {
        return $this->childRepository->workerWards($wardIds);
    }

    public function townshipsForWards(
        Collection $wardIds
    ): EloquentCollection {
        return $this->childRepository->townshipsForWards($wardIds);
    }

    public function childIsAssigned(
        int $childId,
        Collection $wardIds
    ): bool {
        return $this->childRepository->childIsAssigned(
            $childId,
            $wardIds
        );
    }

    public function findAssignedChild(
        int $childId,
        Collection $wardIds
    ): Child {
        return $this->childRepository->findAssignedChild(
            $childId,
            $wardIds
        );
    }

    public function findAssignedRegistration(
        int $registrationId,
        Collection $wardIds
    ): ChildRegistration {
        return $this->childRepository->findAssignedRegistration(
            $registrationId,
            $wardIds
        );
    }

    public function parentRegistrations(
        int $userId
    ): LengthAwarePaginator {
        return $this->childRepository->parentRegistrations($userId);
    }

    public function parentFormOptions(): array
    {
        return $this->childRepository->parentFormOptions();
    }

    /*
    |--------------------------------------------------------------------------
    | Automatic Vaccination Schedule Generation
    |--------------------------------------------------------------------------
    */

    private function generateVaccinationSchedules(Child $child): void
    {
        $plannedStatus = MasterDataItem::query()
            ->where('key', 'planned')
            ->whereHas('category', function ($query): void {
                $query->where('key', 'status');
            })
            ->firstOrFail();

        $child->loadMissing('sexValue');

        $childSex = $child->sexValue?->key;

        $dateOfBirth = Carbon::parse($child->date_of_birth);

        $today = today()->toDateString();

        $guidelines = ImmunizationGuideline::query()
            ->where('is_active', true)
            ->where(function ($query) use ($today): void {
                $query->whereNull('effective_from')
                    ->orWhereDate('effective_from', '<=', $today);
            })
            ->where(function ($query) use ($today): void {
                $query->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $today);
            })
            ->whereHas('vaccine', function ($query): void {
                $query->where('is_active', true);
            })
            ->get();

        foreach ($guidelines as $guideline) {
            // Skip guidelines restricted to another sex.
            if (
                $guideline->target_sex !== null
                && $guideline->target_sex !== $childSex
            ) {
                continue;
            }

            // Calculate the recommended date from the child's DOB.
            if ($guideline->recommended_age_days !== null) {
                $dueDate = $dateOfBirth->copy()
                    ->addDays($guideline->recommended_age_days);
            } elseif ($guideline->recommended_age_months !== null) {
                $dueDate = $dateOfBirth->copy()
                    ->addMonthsNoOverflow(
                        $guideline->recommended_age_months
                    );
            } else {
                continue;
            }

            // Avoid duplicate schedules for the same child and dose.
            VaccinationSchedule::query()->firstOrCreate(
                [
                    'child_id' => $child->getKey(),
                    'vaccine_id' => $guideline->vaccine_id,
                    'dose_number' => $guideline->dose_number,
                ],
                [
                    'guideline_id' => $guideline->guideline_id,
                    'due_date' => $dueDate->toDateString(),
                    'status_value_id' => $plannedStatus->getKey(),
                ]
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Health Worker Child Registration
    |--------------------------------------------------------------------------
    */

    public function registerChildByHealthWorker(
        array $data,
        int $userId,
        Collection $wardIds
    ): Child {
        $ward = $this->childRepository->findAssignedWard(
            (int) $data['ward_id'],
            (int) $data['township_id'],
            $wardIds
        );

        if (! $ward) {
            throw ValidationException::withMessages([
                'ward_id' => 'Select a village assigned to you in the selected township.',
            ]);
        }

        return DB::transaction(function () use (
            $data,
            $userId,
            $ward
        ): Child {
            $child = $this->childRepository->createHealthWorkerChild(
                $data,
                $userId,
                (int) $ward->getKey()
            );

            $this->generateVaccinationSchedules($child);

            return $child;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Parent Registration Review
    |--------------------------------------------------------------------------
    */

    public function verifyRegistration(
        ChildRegistration $childRegistration,
        int $reviewerId
    ): void {
        DB::transaction(function () use (
            $childRegistration,
            $reviewerId
        ): void {
            $child = $this->childRepository->verifyRegistration(
                (int) $childRegistration->getKey(),
                $reviewerId
            );

            $this->generateVaccinationSchedules($child);
        });
    }

    public function requestCorrection(
        ChildRegistration $childRegistration,
        string $correctionNote,
        int $reviewerId
    ): void {
        $this->childRepository->requestCorrection(
            (int) $childRegistration->getKey(),
            $correctionNote,
            $reviewerId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Parent Child Registration
    |--------------------------------------------------------------------------
    */

    public function submitParentRegistration(
        array $data,
        int $parentUserId
    ): ChildRegistration {
        return $this->childRepository->createParentRegistration(
            $data,
            $parentUserId
        );
    }

    public function resubmitParentRegistration(
        ChildRegistration $childRegistration,
        array $data
    ): bool {
        abort_unless(
            $childRegistration->status
                === ChildRegistration::STATUS_CORRECTION_REQUESTED,
            404
        );

        return $this->childRepository->resubmitParentRegistration(
            (int) $childRegistration->getKey(),
            $data
        );
    }
}
