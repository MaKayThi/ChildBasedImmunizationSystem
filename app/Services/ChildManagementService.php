<?php

namespace App\Services;

use App\Contracts\ChildManagementInterface;
use App\Models\Child;
use App\Models\ChildRegistration;
use App\Models\ImmunizationGuideline;
use App\Models\MasterDataItem;
use App\Models\VaccinationSchedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChildManagementService extends Common
{
    private const GUARDIAN_RELATIONSHIPS = [
        'Mother', 'Father', 'Parent', 'Grandparent', 'Sibling', 'Other',
    ];

    public function __construct(ChildManagementInterface $repository)
    {
        parent::__construct($repository);
    }

    /** @return ChildManagementInterface */
    protected function repo(): ChildManagementInterface
    {
        return $this->repository;
    }

    public function activeWardIds(int $userId): Collection
    {
        return $this->repo()->activeWardIds($userId);
    }

    public function isActiveGenderOption(int $genderId): bool
    {
        return $this->repo()->isActiveGenderOption($genderId);
    }

    public function childIsAssigned(int $childId, Collection $wardIds): bool
    {
        return $this->repo()->childIsAssigned($childId, $wardIds);
    }

    public function healthWorkerIndexData(array $filters, int $userId): array
    {
        $wardIds = $this->activeWardIds($userId);
        $tab = $filters['tab'] ?? 'children';

        return [
            'tab' => $tab,
            'records' => $tab === 'children'
                ? $this->repo()->childrenForIndex($filters, $wardIds)
                : $this->repo()->registrationsForIndex($filters, $wardIds),
            'filters' => $filters,
            'villages' => $this->repo()->assignedWards($wardIds),
            'genderOptions' => $this->repo()->genderOptions(),
            'stats' => $this->repo()->childStats($wardIds),
        ];
    }

    public function workerCreateData(int $userId): array
    {
        $wardIds = $this->activeWardIds($userId);

        return [
            'villages' => $this->repo()->workerWards($wardIds),
            'townships' => $this->repo()->townshipsForWards($wardIds),
            'genderOptions' => $this->repo()->genderOptions(),
            'guardianRelationships' => self::GUARDIAN_RELATIONSHIPS,
        ];
    }

    public function findAssignedChild(int $childId, int $userId): Child
    {
        return $this->repo()->findAssignedChild($childId, $this->activeWardIds($userId));
    }

    public function findAssignedRegistration(int $registrationId, int $userId): ChildRegistration
    {
        return $this->repo()->findAssignedRegistration($registrationId, $this->activeWardIds($userId));
    }

    public function parentRegistrations(int $userId)
    {
        return $this->repo()->parentRegistrations($userId);
    }

    public function parentFormOptions(): array
    {
        return $this->repo()->parentFormOptions();
    }

    public function registerChildByHealthWorker(array $data, int $userId): Child
    {
        $wardIds = $this->activeWardIds($userId);
        $ward = $this->repo()->findAssignedWard((int) $data['ward_id'], (int) $data['township_id'], $wardIds);

        if (! $ward) {
            throw ValidationException::withMessages([
                'ward_id' => 'Select a village assigned to you in the selected township.',
            ]);
        }

        return DB::transaction(function () use ($data, $userId, $ward): Child {
            $child = $this->repo()->createHealthWorkerChild($data, $userId, (int) $ward->getKey());
            $this->generateVaccinationSchedules($child);

            return $child;
        });
    }

    public function verifyRegistration(ChildRegistration $childRegistration, int $reviewerId): void
    {
        DB::transaction(function () use ($childRegistration, $reviewerId): void {
            $child = $this->repo()->verifyRegistration((int) $childRegistration->getKey(), $reviewerId);
            $this->generateVaccinationSchedules($child);
        });
    }

    public function requestCorrection(ChildRegistration $childRegistration, string $correctionNote, int $reviewerId): void
    {
        $this->repo()->requestCorrection((int) $childRegistration->getKey(), $correctionNote, $reviewerId);
    }

    public function submitParentRegistration(array $data, int $parentUserId): ChildRegistration
    {
        return $this->repo()->createParentRegistration($data, $parentUserId);
    }

    public function resubmitParentRegistration(ChildRegistration $childRegistration, array $data): bool
    {
        abort_unless($childRegistration->status === ChildRegistration::STATUS_CORRECTION_REQUESTED, 404);

        return $this->repo()->resubmitParentRegistration((int) $childRegistration->getKey(), $data);
    }

    private function generateVaccinationSchedules(Child $child): void
    {
        $plannedStatus = MasterDataItem::query()
            ->where('key', 'planned')
            ->whereHas('category', fn ($query) => $query->where('key', 'status'))
            ->firstOrFail();

        $child->loadMissing('sexValue');
        $childSex = $child->sexValue?->key;
        $dateOfBirth = Carbon::parse($child->date_of_birth);
        $today = today()->toDateString();

        $guidelines = ImmunizationGuideline::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', $today))
            ->where(fn ($q) => $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', $today))
            ->whereHas('vaccine', fn ($q) => $q->where('is_active', true))
            ->get();

        foreach ($guidelines as $guideline) {
            if ($guideline->target_sex !== null && $guideline->target_sex !== $childSex) {
                continue;
            }

            if ($guideline->recommended_age_days !== null) {
                $dueDate = $dateOfBirth->copy()->addDays($guideline->recommended_age_days);
            } elseif ($guideline->recommended_age_months !== null) {
                $dueDate = $dateOfBirth->copy()->addMonthsNoOverflow($guideline->recommended_age_months);
            } else {
                continue;
            }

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
}
