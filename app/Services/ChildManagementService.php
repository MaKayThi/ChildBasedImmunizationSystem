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
            'vaccines' => $this->repo()->workerVaccines(),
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

    public function verifyRegistration(ChildRegistration $childRegistration, int $reviewerId, array $verificationData = []): void
    {
        DB::transaction(function () use ($childRegistration, $reviewerId, $verificationData): void {
            $child = $this->repo()->verifyRegistration(
                (int) $childRegistration->getKey(),
                $reviewerId,
                $verificationData['verified_dose_dates'] ?? []
            );
            $this->generateVaccinationSchedules($child);
        });
    }

    public function requestCorrection(ChildRegistration $childRegistration, string $correctionNote, int $reviewerId): void
    {
        $this->repo()->requestCorrection((int) $childRegistration->getKey(), $correctionNote, $reviewerId);
    }

    public function submitParentRegistration(array $data, int $parentUserId): ChildRegistration
    {
        $priorVaccinations = $data['prior_vaccinations'] ?? [];
        unset($data['prior_vaccinations']);

        return $this->repo()->createParentRegistration($data, $parentUserId, $priorVaccinations);
    }

    public function resubmitParentRegistration(ChildRegistration $childRegistration, array $data): bool
    {
        abort_unless($childRegistration->status === ChildRegistration::STATUS_CORRECTION_REQUESTED, 404);
        $priorVaccinations = $data['prior_vaccinations'] ?? [];
        unset($data['prior_vaccinations']);

        return $this->repo()->resubmitParentRegistration(
            (int) $childRegistration->getKey(),
            $data,
            $priorVaccinations
        );
    }

    private function generateVaccinationSchedules(Child $child): void
    {
        $scheduleStatuses = MasterDataItem::query()
            ->whereIn('key', ['planned', 'upcoming', 'overdue', 'skipped'])
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query
                ->where('key', 'status')
                ->where('is_active', true))
            ->get()
            ->keyBy('key');

        if (! $scheduleStatuses->has('planned')) {
            throw new \RuntimeException('The active Planned status value is missing.');
        }

        $child->loadMissing('sexValue');
        $childSex = $child->sexValue?->key;
        $dateOfBirth = Carbon::parse($child->date_of_birth);
        $today = today()->toDateString();

        $guidelines = ImmunizationGuideline::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('effective_from')->orWhereDate('effective_from', '<=', $today))
            ->where(fn ($q) => $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', $today))
            ->whereHas('vaccine', fn ($q) => $q->where('is_active', true))
            ->orderBy('vaccine_id')
            ->orderBy('dose_number')
            ->get();
        $recordsByVaccine = $child->vaccinationRecords()
            ->orderBy('administered_at')
            ->get()
            ->groupBy('vaccine_id');

        foreach ($guidelines as $guideline) {
            if ($guideline->target_sex !== null && $guideline->target_sex !== $childSex) {
                continue;
            }

            $vaccineRecords = $recordsByVaccine->get($guideline->vaccine_id, collect());
            if ($vaccineRecords->contains('dose_number', $guideline->dose_number)) {
                continue;
            }

            $requiresManualReview = false;
            $reviewReason = null;
            $dueDate = null;

            if ($vaccineRecords->isEmpty()) {
                $dueDate = $this->guidelineAgeDate(
                    $dateOfBirth,
                    $guideline->recommended_age_days,
                    $guideline->recommended_age_months
                );
            } elseif ($vaccineRecords->contains(fn ($record) => $record->dose_number === null)) {
                $requiresManualReview = true;
                $reviewReason = 'Verified history contains a dose without a confirmed dose number.';
            } else {
                $previousDose = $vaccineRecords
                    ->where('dose_number', $guideline->dose_number - 1)
                    ->sortByDesc('administered_at')
                    ->first();
                $minimumAgeDate = $this->guidelineAgeDate(
                    $dateOfBirth,
                    $guideline->minimum_age_days,
                    $guideline->minimum_age_months
                );
                $minimumIntervalDate = $this->guidelineIntervalDate(
                    $previousDose?->administered_at,
                    $guideline->minimum_interval_days,
                    $guideline->minimum_interval_months
                );

                if (! $previousDose) {
                    $requiresManualReview = true;
                    $reviewReason = 'Verified history is missing the immediately preceding dose needed to calculate catch-up timing.';
                } elseif (! $minimumAgeDate || ! $minimumIntervalDate) {
                    $requiresManualReview = true;
                    $reviewReason = 'Approved minimum-age and minimum-interval guidance is incomplete for this catch-up dose.';
                } else {
                    $recommendedDate = $this->guidelineAgeDate(
                        $dateOfBirth,
                        $guideline->recommended_age_days,
                        $guideline->recommended_age_months
                    );
                    $dueDate = today();
                    foreach ([
                        today(),
                        $minimumAgeDate,
                        $minimumIntervalDate,
                        $recommendedDate,
                    ] as $candidateDate) {
                        if ($candidateDate && $candidateDate->gt($dueDate)) {
                            $dueDate = $candidateDate->copy();
                        }
                    }

                    $maximumAgeDate = $this->guidelineAgeDate(
                        $dateOfBirth,
                        $guideline->maximum_age_days,
                        $guideline->maximum_age_months
                    );
                    if ($maximumAgeDate && $dueDate->gt($maximumAgeDate)) {
                        $requiresManualReview = true;
                        $reviewReason = 'The calculated catch-up date exceeds the approved maximum age.';
                        $dueDate = null;
                    }
                }
            }

            if (! $requiresManualReview && ! $dueDate) {
                continue;
            }

            $statusKey = $dueDate && ! $requiresManualReview
                ? VaccinationSchedule::scheduledStatusKey($dueDate)
                : 'planned';
            $status = $scheduleStatuses->get($statusKey);

            if (! $status) {
                throw new \RuntimeException(
                    "The active {$statusKey} vaccination schedule status value is missing."
                );
            }

            VaccinationSchedule::query()->firstOrCreate(
                [
                    'child_id' => $child->getKey(),
                    'vaccine_id' => $guideline->vaccine_id,
                    'dose_number' => $guideline->dose_number,
                ],
                [
                    'guideline_id' => $guideline->guideline_id,
                    'due_date' => $dueDate?->toDateString(),
                    'requires_manual_review' => $requiresManualReview,
                    'review_reason' => $reviewReason,
                    'status_value_id' => $status->getKey(),
                ]
            );
        }
    }

    private function guidelineAgeDate(
        Carbon $dateOfBirth,
        ?int $days,
        ?int $months
    ): ?Carbon {
        if ($days !== null) {
            return $dateOfBirth->copy()->addDays($days);
        }

        return $months !== null
            ? $dateOfBirth->copy()->addMonthsNoOverflow($months)
            : null;
    }

    private function guidelineIntervalDate(
        ?Carbon $previousDoseDate,
        ?int $days,
        ?int $months
    ): ?Carbon {
        if (! $previousDoseDate) {
            return null;
        }

        if ($days !== null) {
            return $previousDoseDate->copy()->addDays($days);
        }

        return $months !== null
            ? $previousDoseDate->copy()->addMonthsNoOverflow($months)
            : null;
    }
}
