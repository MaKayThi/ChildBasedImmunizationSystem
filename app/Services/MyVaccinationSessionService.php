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
            'statuses' => self::STATUSES,
        ];
    }

    public function getEligibleChildren(
        User $user,
        int $wardId,
        array $vaccineIds,
        string $sessionDate,
        ?VaccinationSession $session = null
    ): array {
        $wardIds = $this->activeWardIds($user);
        $this->assertAssignedVillage($wardId, $wardIds);

        $existingChildIds = $session?->children()->pluck('child_id')->all() ?? [];
        $children = $this->sessionRepository->getEligibleChildren(
            $wardId,
            $vaccineIds,
            $sessionDate,
            $existingChildIds
        );

        return $children->map(fn (Child $child): array => [
            'id' => (string) $child->child_id,
            'name' => $child->full_name,
            'age' => $child->date_of_birth?->age,
            'guardian' => $child->guardian?->full_name
                ?: $child->guardian?->user?->name
                ?: '—',
            'vaccines' => $child->schedules
                ->pluck('vaccine.vaccine_name')
                ->filter()
                ->unique()
                ->values(),
            'already_linked' => in_array(
                (int) $child->child_id,
                array_map('intval', $existingChildIds),
                true
            ),
        ])->values()->all();
    }

    public function createSession(array $data, User $user): VaccinationSession
    {
        $wardIds = $this->activeWardIds($user);
        $this->assertAssignedVillage((int) $data['village_id'], $wardIds);

        $childIds = $this->validatedEligibleChildIds($data);
        $status = $this->getStatusItem('planned');
        $data['status_value_id'] = $status->getKey();

        return $this->sessionRepository->createSession(
            $data,
            (int) $user->getKey(),
            $childIds
        );
    }

    public function updateSession(
        VaccinationSession $session,
        array $data,
        User $user
    ): ?VaccinationSession {
        if (! $this->assertSessionEditable($session, $user)) {
            return null;
        }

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

        $childIds = $this->validatedEligibleChildIds($data, $session);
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

        $session->load(['vaccines', 'children.child']);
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
            $administeredAt
        ): void {
            foreach ($attendance as $sessionChildId => $entry) {
                $sessionChild = $sessionChildren->get((int) $sessionChildId);
                $errorKey = 'attendance.'.$sessionChildId;

                if (! $sessionChild || ! $sessionChild->child) {
                    throw ValidationException::withMessages([
                        'attendance' => 'One or more children do not belong to this session.',
                    ]);
                }

                $child = $sessionChild->child;
                $existingRecords = VaccinationRecord::query()
                    ->where('session_id', $session->session_id)
                    ->where('child_id', $child->child_id)
                    ->get(['schedule_id']);

                if ($entry['status'] === 'absent') {
                    if ($existingRecords->isNotEmpty()) {
                        throw ValidationException::withMessages([
                            $errorKey.'.status' => 'Attendance cannot be changed to absent after a vaccine has been recorded.',
                        ]);
                    }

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

                    continue;
                }

                $dueSchedules = VaccinationSchedule::query()
                    ->where('child_id', $child->child_id)
                    ->whereIn('vaccine_id', $plannedVaccineIds)
                    ->whereNull('completed_at')
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<=', $session->session_date->toDateString())
                    ->orderBy('due_date')
                    ->orderBy('vaccine_id')
                    ->orderBy('dose_number')
                    ->lockForUpdate()
                    ->get();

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
                }

                $sessionChild->attendance_status_value_id = $presentStatus->getKey();
                $sessionChild->save();

                FollowUpLog::query()
                    ->where('session_id', $session->session_id)
                    ->where('child_id', $child->child_id)
                    ->delete();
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

        return $this->sessionRepository->getSessionForView($session);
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

    private function validatedEligibleChildIds(
        array $data,
        ?VaccinationSession $session = null
    ): array {
        $existingChildIds = $session?->children()->pluck('child_id')->all() ?? [];
        $eligibleChildIds = $this->sessionRepository
            ->getEligibleChildren(
                (int) $data['village_id'],
                array_column($data['vaccines'], 'vaccine_id'),
                $data['session_date'],
                $existingChildIds
            )
            ->pluck('child_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $selectedChildIds = array_map('intval', $data['children'] ?? []);

        if (array_diff($selectedChildIds, $eligibleChildIds) !== []) {
            throw ValidationException::withMessages([
                'children' => 'Choose only children eligible for the selected vaccines in this village.',
            ]);
        }

        return array_values(array_unique($selectedChildIds));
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
