<?php

namespace App\Services;

use App\Contracts\MyImmunizationMonitoringInterface;
use App\Models\User;
use App\Models\VaccinationSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\LazyCollection;
use RuntimeException;
use Illuminate\Validation\ValidationException;

class MyImmunizationMonitoringService extends Common
{
    public const TABS = [
        'all' => 'All Schedules',
        'upcoming' => 'Upcoming',
        'due-overdue' => 'Overdue',
        'defaulter-follow-up' => 'Defaulter / Follow-up',
        'manual-review' => 'Manual Review',
    ];

    public const STATUSES = [
        'upcoming' => 'Upcoming',
        'overdue' => 'Overdue',
        'skipped' => 'Skipped',
        'completed' => 'Completed',
        'manual-review' => 'Manual Review',
    ];

    protected MyImmunizationMonitoringInterface $monitoringRepository;

    public function __construct(MyImmunizationMonitoringInterface $repository)
    {
        parent::__construct($repository);
        $this->monitoringRepository = $repository;
    }

    public function indexData(User $user, array $filters): array
    {
        $filters = $this->normalizeFilters($filters);
        $wardIds = $this->monitoringRepository->activeWardIds(
            (int) $user->getKey()
        );
        $this->assertVillageFilterAssigned($filters, $wardIds);

        $dueThrough = today()->addDays(30)->toDateString();
        $counts = $this->monitoringRepository->monitoringCounts(
            $wardIds,
            $dueThrough
        );

        return [
            'schedules' => $this->monitoringRepository->schedules(
                $wardIds,
                $filters,
                $dueThrough
            ),
            'villages' => $this->monitoringRepository->assignedVillages($wardIds),
            'vaccines' => $this->monitoringRepository->activeVaccines(),
            'filters' => $filters,
            'tabs' => self::TABS,
            'statuses' => self::STATUSES,
            'stats' => [
                'upcoming' => $counts['upcoming'],
                'due_overdue' => $counts['due_overdue'],
                'completed' => $counts['completed'],
                'follow_up' => $counts['follow_up'],
            ],
            'tabCounts' => [
                'all' => $counts['all'],
                'upcoming' => $counts['upcoming'],
                'due-overdue' => $counts['due_overdue'],
                'defaulter-follow-up' => $counts['defaulter_follow_up'],
                'manual-review' => $counts['manual_review'],
            ],
        ];
    }

    public function exportRows(User $user, array $filters): LazyCollection
    {
        $filters = $this->normalizeFilters($filters);
        $wardIds = $this->monitoringRepository->activeWardIds(
            (int) $user->getKey()
        );
        $this->assertVillageFilterAssigned($filters, $wardIds);
        $dueThrough = today()->addDays(30)->toDateString();

        return LazyCollection::make(function () use ($wardIds, $filters, $dueThrough) {
            $afterId = 0;
            $limit = 500;

            do {
                $schedules = $this->monitoringRepository->exportChunk(
                    $wardIds,
                    $filters,
                    $dueThrough,
                    $afterId,
                    $limit
                );

                foreach ($schedules as $schedule) {
                    yield $this->exportRow($schedule);
                }

                if ($schedules->isEmpty()) {
                    break;
                }

                $afterId = (int) $schedules->last()->schedule_id;
            } while ($schedules->count() === $limit);
        });
    }

    public function refreshScheduleStatuses(): int
    {
        $statusIds = $this->monitoringRepository->scheduleStatusIds([
            'completed',
            'upcoming',
            'overdue',
            'skipped',
        ]);
        $missingStatuses = array_diff(
            ['completed', 'upcoming', 'overdue', 'skipped'],
            array_keys($statusIds)
        );

        if ($missingStatuses !== []) {
            throw new RuntimeException(
                'Missing active schedule status values: '.implode(', ', $missingStatuses)
            );
        }

        return $this->monitoringRepository->refreshScheduleStatuses(
            Carbon::today(),
            $statusIds
        );
    }

    public function findScheduleForEdit(
        int $scheduleId,
        User $user
    ): ?VaccinationSchedule {
        $wardIds = $this->monitoringRepository->activeWardIds(
            (int) $user->getKey()
        );
        $schedule = $this->monitoringRepository->findAssignedSchedule(
            $scheduleId,
            $wardIds
        );

        if (! $schedule || $schedule->completed_at) {
            return null;
        }

        return $schedule;
    }

    public function updateSchedule(
        int $scheduleId,
        array $data,
        User $user
    ): bool {
        $wardIds = $this->monitoringRepository->activeWardIds(
            (int) $user->getKey()
        );
        $schedule = $this->monitoringRepository->findAssignedSchedule(
            $scheduleId,
            $wardIds
        );

        if (! $schedule || $schedule->completed_at) {
            return false;
        }

        if (! empty($data['reminder_date']) && empty($data['due_date'])) {
            throw ValidationException::withMessages([
                'reminder_date' => 'Set a due date before scheduling a reminder.',
            ]);
        }

        if (
            ! empty($data['reminder_date'])
            && $data['reminder_date'] > $data['due_date']
        ) {
            throw ValidationException::withMessages([
                'reminder_date' => 'The reminder date must be on or before the due date.',
            ]);
        }

        if ($schedule->requires_manual_review) {
            if (empty($data['due_date'])) {
                throw ValidationException::withMessages([
                    'due_date' => 'Set a Health Worker reviewed date before clearing manual review.',
                ]);
            }

            if (
                $schedule->child?->date_of_birth
                && $data['due_date'] < $schedule->child->date_of_birth->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'due_date' => 'The reviewed due date cannot be before the child’s date of birth.',
                ]);
            }

            $data['requires_manual_review'] = false;
            $data['manual_reviewed_by_user_id'] = $user->getKey();
            $data['manual_reviewed_at'] = now();
        }

        $requiresManualReview = $data['requires_manual_review']
            ?? $schedule->requires_manual_review;

        if (! empty($data['due_date']) && ! $requiresManualReview) {
            $statusKey = VaccinationSchedule::scheduledStatusKey(
                Carbon::parse($data['due_date'])
            );
            $statusId = $this->monitoringRepository
                ->scheduleStatusIds([$statusKey])[$statusKey] ?? null;

            if ($statusId === null) {
                throw new RuntimeException(
                    "The active {$statusKey} vaccination schedule status value is missing."
                );
            }

            $data['status_value_id'] = $statusId;
        }

        return $this->monitoringRepository->updateAssignedSchedule(
            $scheduleId,
            $wardIds,
            $data
        );
    }

    private function assertVillageFilterAssigned(array $filters, $wardIds): void
    {
        if (
            ($filters['village_id'] ?? '') !== ''
            && ! $wardIds->contains((int) $filters['village_id'])
        ) {
            throw ValidationException::withMessages([
                'village_id' => 'Select one of your currently assigned villages.',
            ]);
        }
    }

    private function normalizeFilters(array $filters): array
    {
        $defaults = [
            'search' => '',
            'village_id' => '',
            'vaccine_id' => '',
            'status' => '',
            'tab' => 'all',
            'date_from' => '',
            'date_to' => '',
        ];
        $filters = array_replace($defaults, $filters);

        foreach ($filters as $key => $value) {
            if ($value === null) {
                $filters[$key] = $defaults[$key];
            }
        }

        return $filters;
    }

    private function exportRow(VaccinationSchedule $schedule): array
    {
        return [
            'SCH-'.str_pad((string) $schedule->schedule_id, 3, '0', STR_PAD_LEFT),
            'CH-'.str_pad((string) $schedule->child?->child_id, 3, '0', STR_PAD_LEFT),
            $this->csvCell($schedule->child?->full_name),
            $this->csvCell($this->villageName($schedule)),
            $this->csvCell($schedule->vaccine?->vaccine_name),
            $schedule->dose_number,
            $schedule->due_date?->format('d M Y') ?? '',
            $this->scheduleStatus($schedule),
            $schedule->latestRecord?->administered_at?->format('d M Y') ?? '',
        ];
    }

    private function scheduleStatus(VaccinationSchedule $schedule): string
    {
        if ($schedule->completed_at || $schedule->latestRecord || $schedule->status?->key === 'completed') {
            return 'Completed';
        }

        if ($schedule->requires_manual_review) {
            return 'Manual Review';
        }

        return match ($schedule->calculatedStatusKey(Carbon::today())) {
            'upcoming' => 'Upcoming',
            'overdue' => 'Overdue',
            'skipped' => 'Skipped',
            default => 'Scheduled',
        };
    }

    private function villageName(VaccinationSchedule $schedule): string
    {
        $guardian = $schedule->child?->guardian;

        return $guardian?->user?->userAddresses?->first()?->ward?->name
            ?? $guardian?->ward?->name
            ?? '—';
    }

    private function csvCell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^\s*[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
