<?php

namespace App\Services;

use App\Contracts\MyVaccinationSessionInterface;
use App\Models\Child;
use App\Models\FollowUpLog;
use App\Models\VaccinationRecord;
use App\Models\VaccinationSchedule;
use App\Models\User;
use App\Models\VaccinationSession;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MyVaccinationSessionService extends Common
{
    public const STATUSES = [
        'planned' => 'Planned',
        'completed' => 'Completed',
    ];

    protected MyVaccinationSessionInterface $sessionRepository;
    private VaccinationRecordService $vaccinationRecordService;

    public function __construct(
        MyVaccinationSessionInterface $repository,
        VaccinationRecordService $vaccinationRecordService
    )
    {
        parent::__construct($repository);
        $this->sessionRepository = $repository;
        $this->vaccinationRecordService = $vaccinationRecordService;
    }

    public function activeWardIds(User $user): Collection
    {
        return $this->sessionRepository->activeWardIds((int) $user->getKey());
    }

    public function assignedVillages(Collection $wardIds): Collection
    {
        return $this->sessionRepository->assignedVillages($wardIds);
    }

    public function activeVaccines(): Collection
    {
        return $this->sessionRepository->activeVaccines();
    }

    public function findSession(int $sessionId): ?VaccinationSession
    {
        return $this->sessionRepository->findSession($sessionId);
    }

    public function canEditSession(VaccinationSession $session, User $user): bool
    {
        return $this->assertSessionEditable($session, $user);
    }

    public function getIndexData(User $user, array $filters): array
    {
        $wardIds = $this->activeWardIds($user);

        return [
            'sessions' => $this->sessionRepository->getSessions($wardIds, $filters),
            'villages' => $this->assignedVillages($wardIds),
            'stats' => $this->sessionRepository->getStatistics($wardIds),
            'statuses' => self::STATUSES,
        ];
    }

    public function getCreateData(User $user): array
    {
        $wardIds = $this->activeWardIds($user);

        return [
            'villages' => $this->assignedVillages($wardIds),
            'vaccines' => $this->activeVaccines(),
            'milestoneAges' => $this->sessionRepository->getMilestoneAges(),
            'statuses' => self::STATUSES,
        ];
    }

    public function getEligibleChildren(
        User $user,
        ?int $wardId,
        array $vaccineIds,
        string $sessionType,
        ?int $milestoneAgeMonths,
        string $sessionDate,
        ?VaccinationSession $session = null
    ): array {
        $wardIds = $wardId === null ? collect() : $this->activeWardIds($user);
        if ($wardId !== null) {
            $this->assertAssignedVillage($wardId, $wardIds);
        }

        $children = $wardId !== null
            ? $this->sessionRepository->getEligibleChildren(
                $wardId,
                $vaccineIds,
                $sessionType,
                $milestoneAgeMonths,
                $sessionDate
            )
            : collect();
        $eligibleChildIds = $children->pluck('child_id')->map(
            fn ($id): int => (int) $id
        )->all();

        $existingChildIds = $session?->children()->pluck('child_id')->map(
            fn ($id): int => (int) $id
        )->all() ?? [];
        $routineDoseDefinitions = collect();
        $routineVaccineIds = [];

        if ($sessionType === 'routine' && $milestoneAgeMonths !== null) {
            $routineDoseDefinitions = $this->sessionRepository
                ->getRoutineDoseDefinitions($sessionDate, $milestoneAgeMonths);
            $routineVaccineIds = $routineDoseDefinitions
                ->pluck('vaccine_id')
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        if ($session && $wardId !== null && $this->sessionPlanMatches(
            $session,
            $wardId,
            $vaccineIds,
            $sessionType,
            $milestoneAgeMonths,
            $sessionDate
        )) {
            $existingChildrenQuery = $session->children();
            if ($eligibleChildIds !== []) {
                $existingChildrenQuery->whereNotIn('child_id', $eligibleChildIds);
            }

            $existingChildrenQuery
                ->with([
                    'child.guardian:guardian_id,user_id,full_name',
                    'child.guardian.user:id,first_name,middle_name,last_name',
                ])
                ->get()
                ->each(function ($sessionChild) use ($children): void {
                    if (! $sessionChild->child) {
                        return;
                    }

                    $sessionChild->child->setRelation('schedules', collect());
                    $children->push($sessionChild->child);
                });
            $children = $children->sortBy('full_name')->values();
        }

        return [
            'children' => $children->map(fn (Child $child): array => [
                'id' => (string) $child->child_id,
                'name' => $child->full_name,
                'age' => $this->ageAtDate($child, $sessionDate),
                'guardian' => $child->guardian?->full_name
                    ?: $child->guardian?->user?->name
                    ?: '—',
                'vaccines' => $child->schedules
                    ->pluck('vaccine.vaccine_name')
                    ->filter()
                    ->unique()
                    ->values(),
                'doses' => $child->schedules->map(fn ($schedule): array => [
                    'schedule_id' => (int) $schedule->schedule_id,
                    'vaccine_id' => (int) $schedule->vaccine_id,
                    'vaccine_name' => $schedule->vaccine?->vaccine_name ?? 'Vaccine',
                    'dose_number' => (int) $schedule->dose_number,
                    'due_date' => $schedule->due_date?->toDateString(),
                ])->values(),
                'eligible' => $child->schedules->isNotEmpty(),
                'already_linked' => in_array((int) $child->child_id, $existingChildIds, true),
            ])->values()->all(),
            'routine_doses' => $sessionType === 'routine' && $milestoneAgeMonths !== null
                ? $this->routineDoseData($routineDoseDefinitions, $vaccineIds)
                : [],
            'routine_vaccine_ids' => $routineVaccineIds,
            'routine_vaccines' => $routineDoseDefinitions
                ->unique('vaccine_id')
                ->map(fn ($guideline): array => [
                    'vaccine_id' => (int) $guideline->vaccine_id,
                    'vaccine_name' => $guideline->vaccine?->vaccine_name ?? 'Vaccine',
                ])
                ->values()
                ->all(),
        ];
    }

    public function getVaccineRequestRequirements(
        VaccinationSession $session,
        User $user
    ): array {
        $wardIds = $this->activeWardIds($user);
        $this->assertAssignedVillage((int) $session->village_id, $wardIds);

        if ((int) $session->created_by_user_id !== (int) $user->getKey()) {
            throw ValidationException::withMessages([
                'session_id' => 'Select a vaccination session that you created.',
            ]);
        }

        $session->loadMissing(['status', 'vaccines.vaccine']);

        if ($session->status?->key === 'completed') {
            throw ValidationException::withMessages([
                'session_id' => 'Completed vaccination sessions cannot receive vaccine requests.',
            ]);
        }

        $sessionDate = $session->session_date?->toDateString();
        if ($sessionDate === null) {
            throw ValidationException::withMessages([
                'session_id' => 'The selected vaccination session has no session date.',
            ]);
        }

        $vaccineIds = $session->vaccines
            ->pluck('vaccine_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
        $participantIds = $session->children()
            ->pluck('child_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();
        $eligibleData = $this->getEligibleChildren(
            $user,
            (int) $session->village_id,
            $vaccineIds,
            $session->session_type,
            $session->milestone_age_months,
            $sessionDate,
            $session
        );
        $participantDoses = collect($eligibleData['children'])
            ->filter(fn (array $child): bool => $participantIds->contains((int) $child['id']))
            ->flatMap(fn (array $child) => collect($child['doses'])->map(
                fn (array $dose): array => $dose + ['child_id' => (int) $child['id']]
            ))
            ->unique('schedule_id')
            ->values();

        $requirements = $session->vaccines
            ->map(function ($sessionVaccine) use ($participantDoses): array {
                $vaccineId = (int) $sessionVaccine->vaccine_id;
                $doses = $participantDoses
                    ->where('vaccine_id', $vaccineId)
                    ->values();

                return [
                    'vaccine_id' => $vaccineId,
                    'vaccine_name' => $sessionVaccine->vaccine?->vaccine_name ?? 'Vaccine',
                    'children_requiring_count' => $doses
                        ->pluck('child_id')
                        ->unique()
                        ->count(),
                    'required_doses' => $doses->count(),
                ];
            })
            ->values()
            ->all();

        return [
            'target_children_count' => $participantIds->count(),
            'vaccines' => $requirements,
        ];
    }

    public function createSession(array $data, User $user): VaccinationSession
    {
        return DB::transaction(function () use ($data, $user): VaccinationSession {
            $wardIds = $this->activeWardIds($user);
            $this->assertAssignedVillage((int) $data['village_id'], $wardIds);

            [$childIds, $data['vaccines']] = $this->validatedSessionPlan($data);
            $status = $this->getStatusItem('planned');
            $data['status_value_id'] = $status->getKey();

            return $this->sessionRepository->createSession(
                $data,
                (int) $user->getKey(),
                $childIds
            );
        });
    }

    public function updateSession(
        VaccinationSession $session,
        array $data,
        User $user
    ): ?VaccinationSession {
        if (! $this->assertSessionEditable($session, $user)) {
            return null;
        }

        return DB::transaction(function () use ($session, $data, $user): VaccinationSession {
            $wardIds = $this->activeWardIds($user);
            $this->assertAssignedVillage((int) $data['village_id'], $wardIds);

            if (
                $data['status'] === 'completed'
                && $data['session_date'] > today()->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'status' => 'A future session cannot be marked completed.',
                ]);
            }

            [$childIds, $data['vaccines']] = $this->validatedSessionPlan($data, $session);
            if ($this->sessionRepository->hasProtectedChildren($session, $childIds)) {
                throw ValidationException::withMessages([
                    'children' => 'Children with attendance details or notes cannot be removed from a session.',
                ]);
            }

            $newVaccineIds = array_map('intval', array_column($data['vaccines'], 'vaccine_id'));
            if (VaccinationRecord::query()
                ->where('session_id', $session->session_id)
                ->whereNotIn('vaccine_id', $newVaccineIds)
                ->exists()) {
                throw ValidationException::withMessages([
                    'vaccines' => 'A vaccine with recorded doses cannot be removed from this session.',
                ]);
            }

            $status = $this->getStatusItem($data['status']);
            $data['status_value_id'] = $status->getKey();

            return $this->sessionRepository->updateSession(
                $session,
                $data,
                $childIds
            );
        });
    }

    public function recordAttendance(
        VaccinationSession $session,
        array $attendance,
        User $user
    ): void {
        if (! $this->assertSessionEditable($session, $user)) {
            throw ValidationException::withMessages([
                'attendance' => 'This vaccination session can no longer be updated.',
            ]);
        }

        if ($session->session_date?->isFuture()) {
            throw ValidationException::withMessages([
                'attendance' => 'Attendance can only be recorded on or after the session date.',
            ]);
        }

        $session->load([
            'vaccines',
            'children.child',
            'children.attendanceStatus',
        ]);
        $sessionChildren = $session->children->keyBy('session_child_id');
        $plannedVaccineIds = $session->vaccines
            ->pluck('vaccine_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $presentStatus = $this->getStatusItem('present');
        $absentStatus = $this->getStatusItem('absent');
        $completedStatus = $this->getStatusItem('completed');
        $wardIds = $this->activeWardIds($user);
        $administeredAt = $session->session_date
            ->copy()
            ->setTimeFromTimeString($session->start_time ?: '00:00');
        $hasNewData = false;

        DB::transaction(function () use (
            $attendance,
            $session,
            $sessionChildren,
            $plannedVaccineIds,
            $presentStatus,
            $absentStatus,
            $completedStatus,
            $wardIds,
            $user,
            $administeredAt,
            &$hasNewData
        ): void {
            $eligibleChildren = $this->sessionRepository->getEligibleChildren(
                (int) $session->village_id,
                $plannedVaccineIds,
                $session->session_type,
                $session->milestone_age_months,
                $session->session_date->toDateString()
            )->keyBy('child_id');

            $hasNewData = false;

            foreach ($attendance as $sessionChildId => $entry) {
                $sessionChild = $sessionChildren->get((int) $sessionChildId);
                $errorKey = 'attendance.'.$sessionChildId;

                if (! $sessionChild || ! $sessionChild->child) {
                    throw ValidationException::withMessages([
                        'attendance' => 'One or more children do not belong to this session.',
                    ]);
                }

                $child = $sessionChild->child;
                $selectedScheduleIds = array_map(
                    'intval',
                    $entry['schedule_ids'] ?? []
                );
                $requestedStatus = $entry['status'] ?? null;

                if ($requestedStatus === '') {
                    $requestedStatus = null;
                }

                if ($requestedStatus === null) {
                    if ($selectedScheduleIds !== []) {
                        throw ValidationException::withMessages([
                            $errorKey.'.status' => 'Select Present before selecting doses.',
                        ]);
                    }

                    continue;
                }

                if (! in_array($requestedStatus, ['present', 'absent'], true)) {
                    throw ValidationException::withMessages([
                        $errorKey.'.status' => 'Select Present or Absent to record attendance.',
                    ]);
                }

                $existingRecords = VaccinationRecord::query()
                    ->where('session_id', $session->session_id)
                    ->where('child_id', $child->child_id)
                    ->get(['schedule_id']);
                $currentStatus = $sessionChild->attendanceStatus?->key;
                $attendanceChanged = $currentStatus !== $requestedStatus;

                if ($requestedStatus === 'absent') {
                    if ($selectedScheduleIds !== []) {
                        throw ValidationException::withMessages([
                            $errorKey.'.schedule_ids' => 'Doses cannot be selected for an absent child.',
                        ]);
                    }

                    if ($existingRecords->isNotEmpty()) {
                        throw ValidationException::withMessages([
                            $errorKey.'.status' => 'Attendance cannot be changed to absent after a vaccine has been recorded.',
                        ]);
                    }

                    if ($attendanceChanged) {
                        $sessionChild->attendance_status_value_id = $absentStatus->getKey();
                        $sessionChild->save();

                        FollowUpLog::query()->updateOrCreate(
                            [
                                'session_id' => $session->session_id,
                                'child_id' => $child->child_id,
                            ],
                            [
                                'user_id' => $user->getKey(),
                                'follow_up_date' => today()->toDateString(),
                                'next_follow_up_date' => $session->session_date->toDateString(),
                                'notes' => 'Absent from vaccination session SES-'
                                    .str_pad((string) $session->session_id, 3, '0', STR_PAD_LEFT),
                            ]
                        );

                        $hasNewData = true;
                    }

                    continue;
                }

                $eligibleChild = $eligibleChildren->get($child->child_id);
                $dueSchedules = $eligibleChild?->schedules
                    ->whereIn('vaccine_id', $plannedVaccineIds)
                    ->sortBy([
                        ['due_date', 'asc'],
                        ['vaccine_id', 'asc'],
                        ['dose_number', 'asc'],
                    ])
                    ->values() ?? collect();
                $eligibleScheduleIds = $dueSchedules
                    ->pluck('schedule_id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();

                if (array_diff($selectedScheduleIds, $eligibleScheduleIds) !== []) {
                    throw ValidationException::withMessages([
                        $errorKey.'.schedule_ids' => 'Select only due doses listed for this child.',
                    ]);
                }

                $dueSchedules = $dueSchedules
                    ->whereIn('schedule_id', $selectedScheduleIds)
                    ->values();
                $dueSchedules = $dueSchedules->isEmpty()
                    ? $dueSchedules
                    : VaccinationSchedule::query()
                        ->whereIn('schedule_id', $dueSchedules->pluck('schedule_id'))
                        ->lockForUpdate()
                        ->get();

                $newRecordsCreated = false;

                foreach ($dueSchedules as $schedule) {
                    if ($existingRecords->contains('schedule_id', $schedule->schedule_id)) {
                        continue;
                    }
                    try {
                        $record = $this->vaccinationRecordService->storeVaccinationRecord([
                            'child_id' => $child->child_id,
                            'vaccine_id' => $schedule->vaccine_id,
                            'schedule_id' => $schedule->schedule_id,
                            'session_id' => $session->session_id,
                            'dose_number' => $schedule->dose_number,
                            'administered_at' => $administeredAt,
                            'record_source' => VaccinationRecord::SOURCE_ADMINISTERED,
                        ], (int) $user->getKey(), $wardIds);
                    } catch (ValidationException $exception) {
                        $message = collect($exception->errors())->flatten()->first();
                        if ($message === null) {
                            throw $exception;
                        }

                        throw ValidationException::withMessages([
                            $errorKey.'.status' => $message,
                        ]);
                    }

                    if (! $record) {
                        throw ValidationException::withMessages([
                            $errorKey.'.status' => 'The selected child is no longer assigned to your village.',
                        ]);
                    }

                    $newRecordsCreated = true;
                }

                if ($attendanceChanged) {
                    $sessionChild->attendance_status_value_id = $presentStatus->getKey();
                    $sessionChild->save();

                    if ($currentStatus === 'absent') {
                        FollowUpLog::query()
                            ->where('session_id', $session->session_id)
                            ->where('child_id', $child->child_id)
                            ->delete();
                    }

                    $hasNewData = true;
                }

                if ($newRecordsCreated) {
                    $hasNewData = true;
                }
            }

            if (! $hasNewData) {
                throw ValidationException::withMessages([
                    'attendance' => 'Select a child attendance status or newly administered dose before saving.',
                ]);
            }

            if (! $session->children()->whereNull('attendance_status_value_id')->exists()) {
                $session->status_value_id = $completedStatus->getKey();
                $session->save();
            }
        });
    }

    public function getSessionForView(VaccinationSession $session, User $user): ?VaccinationSession
    {
        if (! $this->activeWardIds($user)->contains($session->village_id)) {
            return null;
        }

        $session = $this->sessionRepository->getSessionForView($session);
        $eligibleChildren = $this->sessionRepository->getEligibleChildren(
            (int) $session->village_id,
            $session->vaccines->pluck('vaccine_id')->map(fn ($id): int => (int) $id)->all(),
            $session->session_type,
            $session->milestone_age_months,
            $session->session_date->toDateString()
        )->keyBy('child_id');

        foreach ($session->children as $sessionChild) {
            $eligibleChild = $eligibleChildren->get($sessionChild->child_id);
            $sessionChild->child?->setRelation(
                'schedules',
                $eligibleChild?->schedules ?? collect()
            );
        }

        return $session;
    }

    public function getSessionForEdit(VaccinationSession $session, User $user): ?VaccinationSession
    {
        if (! $this->assertSessionEditable($session, $user)) {
            return null;
        }

        return $this->sessionRepository->getSessionForEdit($session);
    }

    public function getExportRows(User $user, array $filters): array
    {
        $wardIds = $this->activeWardIds($user);
        $rows = [];
        $sessions = $this->sessionRepository->getExportSessions($wardIds, $filters);

        $sessions->chunkById(500, function ($chunk) use (&$rows): void {
            foreach ($chunk as $session) {
                $rows[] = [
                    'SES-'.str_pad((string) $session->session_id, 3, '0', STR_PAD_LEFT),
                    $this->csvCell($session->village?->name),
                    $session->session_date?->format('d M Y'),
                    $session->start_time ? substr($session->start_time, 0, 5) : '',
                    $this->csvCell($session->location),
                    $this->csvCell($session->vaccines->pluck('vaccine.vaccine_name')->filter()->join(', ')),
                    $session->children_count,
                    $session->parents_notified_count,
                    $this->statusLabel($session),
                ];
            }
        }, 'session_id', 'session_id');

        return $rows;
    }

    private function assertAssignedVillage(int $wardId, Collection $wardIds): void
    {
        if (! $wardIds->contains($wardId)) {
            throw ValidationException::withMessages([
                'village_id' => 'Select one of your currently assigned villages.',
            ]);
        }
    }

    private function assertSessionEditable(VaccinationSession $session, User $user): bool
    {
        if (! $this->activeWardIds($user)->contains($session->village_id)) {
            return false;
        }

        if ((int) $session->created_by_user_id !== (int) $user->getKey()) {
            return false;
        }

        $session->loadMissing('status');

        return $session->status?->key !== 'completed';
    }

    private function validatedSessionPlan(
        array $data,
        ?VaccinationSession $session = null
    ): array {
        $vaccineIds = array_values(array_unique(array_map(
            'intval',
            $data['vaccine_ids']
        )));
        $eligibleChildren = $this->sessionRepository->getEligibleChildren(
            (int) $data['village_id'],
            $vaccineIds,
            $data['session_type'],
            $data['milestone_age_months'] ?? null,
            $data['session_date']
        );
        $eligibleChildIds = $eligibleChildren
            ->pluck('child_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $selectedChildIds = array_map('intval', $data['children'] ?? []);
        $existingChildIds = [];
        if ($session && $this->sessionPlanMatches(
            $session,
            (int) $data['village_id'],
            $vaccineIds,
            $data['session_type'],
            $data['milestone_age_months'] ?? null,
            $data['session_date']
        )) {
            $existingChildIds = $session->children()
                ->pluck('child_id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }

        if (array_diff($selectedChildIds, array_merge($eligibleChildIds, $existingChildIds)) !== []) {
            throw ValidationException::withMessages([
                'children' => 'Choose only children with eligible vaccine doses in this village.',
            ]);
        }

        $selectedChildIds = array_values(array_unique($selectedChildIds));
        $selectedChildren = $eligibleChildren->whereIn('child_id', $selectedChildIds);

        if ($data['session_type'] === 'routine') {
            $doseDefinitions = $this->sessionRepository->getRoutineDoseDefinitions(
                $data['session_date'],
                (int) $data['milestone_age_months']
            );
            if ($doseDefinitions->isEmpty()) {
                throw ValidationException::withMessages([
                    'milestone_age_months' => 'No active guideline doses apply to this milestone on the session date.',
                ]);
            }

            $doseDefinitions = $doseDefinitions->whereIn('vaccine_id', $vaccineIds);
            $this->assertUnambiguousDoseDefinitions($doseDefinitions);
            $definedVaccineIds = $doseDefinitions
                ->pluck('vaccine_id')
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->all();

            if (array_diff($vaccineIds, $definedVaccineIds) !== []) {
                throw ValidationException::withMessages([
                    'vaccine_ids' => 'Choose vaccines that have active doses for the selected routine milestone.',
                ]);
            }

            $dosesByVaccine = $selectedChildren
                ->flatMap(fn (Child $child) => $child->schedules)
                ->groupBy('vaccine_id');

            $vaccineItems = collect($vaccineIds)
                ->map(fn (int $vaccineId): array => [
                    'vaccine_id' => $vaccineId,
                    'planned_quantity' => (int) ($dosesByVaccine->get($vaccineId)?->count() ?? 0),
                ])
                ->values()
                ->all();
        } else {
            $dosesByVaccine = $selectedChildren
                ->flatMap(fn (Child $child) => $child->schedules)
                ->groupBy('vaccine_id');

            $vaccineItems = collect($vaccineIds)
                ->map(fn (int $vaccineId): array => [
                    'vaccine_id' => $vaccineId,
                    'planned_quantity' => (int) ($dosesByVaccine->get($vaccineId)?->count() ?? 0),
                ])
                ->values()
                ->all();

            if ($selectedChildIds === [] && $vaccineItems === []) {
                $vaccineItems = $data['vaccines'] ?? [];
            }
        }

        if ($selectedChildIds === [] && $data['session_type'] === 'catch_up') {
            $legacyPlanItems = $data['vaccines'] ?? [];
            if ($legacyPlanItems !== []) {
                $vaccineItems = $legacyPlanItems;
            }
        }

        return [$selectedChildIds, $vaccineItems];
    }

    private function sessionPlanMatches(
        VaccinationSession $session,
        int $wardId,
        array $vaccineIds,
        string $sessionType,
        ?int $milestoneAgeMonths,
        string $sessionDate
    ): bool {
        if (
            (int) $session->village_id !== $wardId
            || $session->session_type !== $sessionType
            || $session->session_date?->toDateString() !== $sessionDate
            || (int) ($session->milestone_age_months ?? 0) !== (int) ($milestoneAgeMonths ?? 0)
        ) {
            return false;
        }

        $sessionVaccineIds = $session->vaccines()
            ->pluck('vaccine_id')
            ->map(fn ($id): int => (int) $id)
            ->sort()
            ->values()
            ->all();
        $selectedVaccineIds = array_values(array_unique(array_map('intval', $vaccineIds)));
        sort($selectedVaccineIds);

        return $sessionVaccineIds === $selectedVaccineIds;
    }

    private function routineDoseData(
        Collection $doseDefinitions,
        array $vaccineIds
    ): array
    {
        $doseDefinitions = $doseDefinitions->whereIn(
            'vaccine_id',
            array_map('intval', $vaccineIds)
        );
        $this->assertUnambiguousDoseDefinitions($doseDefinitions);

        return $doseDefinitions
            ->map(fn ($guideline): array => [
                'vaccine_id' => (int) $guideline->vaccine_id,
                'vaccine_name' => $guideline->vaccine?->vaccine_name ?? 'Vaccine',
                'dose_number' => (int) $guideline->dose_number,
            ])
            ->all();
    }

    private function assertUnambiguousDoseDefinitions(Collection $doseDefinitions): void
    {
        $hasDuplicateDose = $doseDefinitions
            ->groupBy(fn ($guideline): string =>
                $guideline->vaccine_id.':'.$guideline->dose_number
            )
            ->contains(fn (Collection $versions): bool => $versions->count() > 1);

        if ($hasDuplicateDose) {
            throw ValidationException::withMessages([
                'milestone_age_months' => 'Multiple active guidelines define the same vaccine dose for this milestone. Ask an administrator to resolve the guideline versions.',
            ]);
        }
    }

    private function ageAtDate(Child $child, string $date): ?string
    {
        if (! $child->date_of_birth) {
            return null;
        }

        $birthDate = $child->date_of_birth->copy()->startOfDay();
        $ageDate = \Illuminate\Support\Carbon::parse($date)->startOfDay();

        if ($birthDate->gt($ageDate)) {
            return null;
        }

        $days = (int) $birthDate->diffInDays($ageDate);
        if ($birthDate->copy()->addMonth()->gt($ageDate)) {
            return $days.' '.Str::plural('day', $days);
        }

        $months = (int) $birthDate->diffInMonths($ageDate);

        if ($months < 24) {
            return $months.' '.Str::plural('month', $months);
        }

        $years = intdiv($months, 12);
        $remainingMonths = $months % 12;

        return $years.' '.Str::plural('year', $years)
            .($remainingMonths > 0
                ? ' '.$remainingMonths.' '.Str::plural('month', $remainingMonths)
                : '');
    }

    private function getStatusItem(string $key): object
    {
        $status = $this->sessionRepository->getStatusItem($key);

        if (! $status) {
            throw new \RuntimeException(
                'The '.$key.' vaccination session status is not configured.'
            );
        }

        return $status;
    }

    private function statusLabel(VaccinationSession $session): string
    {
        $status = $session->status;

        return $status?->label
            ?: $status?->value
            ?: ($status?->key ? Str::headline($status->key) : 'Planned');
    }

    private function csvCell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^\s*[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
