<?php

namespace App\Repositories;

use App\Contracts\MyVaccinationSessionInterface;
use App\Models\Child;
use App\Models\ChildRegistration;
use App\Models\ImmunizationGuideline;
use App\Models\SessionChild;
use App\Models\SessionVaccine;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\VaccinationSchedule;
use App\Models\VaccinationSession;
use App\Models\Vaccine;
use App\Models\Ward;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class MyVaccinationSessionRepository extends BaseRepository implements MyVaccinationSessionInterface
{
    public function __construct()
    {
        parent::__construct('VaccinationSession');
    }

    public function findSession(int $sessionId): ?VaccinationSession
    {
        return VaccinationSession::query()->find($sessionId);
    }

    public function activeWardIds(int $userId): Collection
    {
        return User::query()
            ->findOrFail($userId)
            ->activeHealthWorkerAssignments()
            ->pluck('ward_id')
            ->unique()
            ->values();
    }

    public function assignedVillages(Collection $wardIds): Collection
    {
        return Ward::query()
            ->whereIn('id', $wardIds)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function activeVaccines(): Collection
    {
        return Vaccine::query()
            ->where('is_active', true)
            ->orderBy('vaccine_name')
            ->get(['vaccine_id', 'vaccine_name']);
    }

    public function getMilestoneAges(): Collection
    {
        return ImmunizationGuideline::query()
            ->where('is_active', true)
            ->whereNotNull('recommended_age_months')
            ->whereHas('vaccine', fn (Builder $query) => $query->where('is_active', true))
            ->distinct()
            ->orderBy('recommended_age_months')
            ->pluck('recommended_age_months');
    }

    public function getRoutineDoseDefinitions(
        string $sessionDate,
        int $milestoneAgeMonths
    ): Collection {
        return ImmunizationGuideline::query()
            ->where('is_active', true)
            ->where('recommended_age_months', $milestoneAgeMonths)
            ->where(fn (Builder $query) => $query
                ->whereNull('effective_from')
                ->orWhereDate('effective_from', '<=', $sessionDate))
            ->where(fn (Builder $query) => $query
                ->whereNull('effective_until')
                ->orWhereDate('effective_until', '>=', $sessionDate))
            ->whereHas('vaccine', fn (Builder $query) => $query->where('is_active', true))
            ->with('vaccine:vaccine_id,vaccine_name')
            ->orderBy('vaccine_id')
            ->orderBy('dose_number')
            ->get();
    }

    public function getSessions(Collection $wardIds, array $filters = []): LengthAwarePaginator
    {
        return $this->sessionsQuery($wardIds, $filters)
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->orderBy('session_id')
            ->paginate(6)
            ->withQueryString();
    }

    public function getExportSessions(Collection $wardIds, array $filters = []): Builder
    {
        return $this->sessionsQuery($wardIds, $filters)
            ->orderBy('session_date')
            ->orderBy('session_id');
    }

    public function getStatistics(Collection $wardIds): array
    {
        $baseSessions = VaccinationSession::query()->whereIn('village_id', $wardIds);

        return [
            'upcoming' => (clone $baseSessions)
                ->whereDate('session_date', '>=', today())
                ->where(fn (Builder $query) => $query
                    ->whereNull('status_value_id')
                    ->orWhereHas('status', fn (Builder $statusQuery) => $statusQuery->where('key', 'planned')))
                ->count(),
            'today' => (clone $baseSessions)->whereDate('session_date', today())->count(),
            'completed' => (clone $baseSessions)
                ->whereHas('status', fn (Builder $query) => $query->where('key', 'completed'))
                ->count(),
            'parents_notified' => DB::table('notifications')
                ->join('vaccination_sessions', 'notifications.session_id', '=', 'vaccination_sessions.session_id')
                ->whereIn('vaccination_sessions.village_id', $wardIds)
                ->whereNotNull('notifications.sent_at')
                ->count(),
        ];
    }

    public function getEligibleChildren(
        int $wardId,
        array $vaccineIds,
        string $sessionType,
        ?int $milestoneAgeMonths,
        string $sessionDate
    ): EloquentCollection {
        $vaccineIds = array_map('intval', $vaccineIds);
        $dueScheduleQuery = static fn (Builder|HasMany $query) => $query
            ->whereIn('vaccine_id', $vaccineIds)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $sessionDate);

        $scheduleQuery = function (Builder|HasMany $query) use (
            $dueScheduleQuery,
            $sessionType,
            $milestoneAgeMonths,
            $sessionDate
        ) {
            $dueScheduleQuery($query);
            return $query->where('requires_manual_review', false)
                ->whereHas('vaccine', fn (Builder $vaccineQuery) => $vaccineQuery
                    ->where('is_active', true))
                ->whereHas('guideline', function (Builder $guidelineQuery) use (
                    $sessionType,
                    $milestoneAgeMonths,
                    $sessionDate
                ): void {
                    $guidelineQuery
                        ->where('is_active', true)
                        ->where(fn (Builder $query) => $query
                            ->whereNull('effective_from')
                            ->orWhereDate('effective_from', '<=', $sessionDate))
                        ->where(fn (Builder $query) => $query
                            ->whereNull('effective_until')
                            ->orWhereDate('effective_until', '>=', $sessionDate));

                    if ($sessionType === 'routine') {
                        $guidelineQuery->where(
                            'recommended_age_months',
                            $milestoneAgeMonths
                        );
                    }
                });
        };

        $children = Child::query()
            ->whereNotNull('date_of_birth')
            ->whereDate('date_of_birth', '<=', $sessionDate)
            ->whereHas('guardian', function (Builder $query) use ($wardId): void {
                $query->where(function (Builder $locationQuery) use ($wardId): void {
                    $locationQuery
                        ->where('ward_id', $wardId)
                        ->orWhere(function (Builder $fallbackQuery) use ($wardId): void {
                            $fallbackQuery
                                ->whereNull('ward_id')
                                ->whereHas('user.userAddresses', fn (Builder $addressQuery) => $addressQuery
                                    ->where('ward_id', $wardId)
                                    ->where('is_active', true)
                                    ->whereNull('ended_at'));
                        });
                });
            })
            ->whereHas('schedules', $scheduleQuery)
            ->with([
                'guardian:guardian_id,user_id,full_name',
                'guardian.user:id,first_name,middle_name,last_name',
                'sexValue:id,key',
                'vaccinationRecords:record_id,child_id,vaccine_id,schedule_id,dose_number,administered_at',
                'schedules' => fn (HasMany $query) => $scheduleQuery($query)
                    ->with(array_merge(
                        config('eager.models.'.VaccinationSchedule::class.'.eager_load', []),
                        [
                        'vaccine:vaccine_id,vaccine_name',
                        'guideline',
                        ]
                    )),
            ])
            ->orderBy('full_name')
            ->get(['child_id', 'guardian_id', 'full_name', 'date_of_birth']);

        $sessionDateValue = Carbon::parse($sessionDate)->startOfDay();

        return $children
            ->map(function (Child $child) use ($sessionDateValue, $sessionType): Child {
                $records = $child->vaccinationRecords
                    ->filter(fn ($record): bool => $record->administered_at
                        && $record->administered_at->copy()->startOfDay()->lte($sessionDateValue));

                $eligibleSchedules = $child->schedules
                    ->filter(fn ($schedule): bool => $this->scheduleIsEligible(
                        $child,
                        $schedule,
                        $records,
                        $sessionDateValue,
                        $sessionType
                    ))
                    ->values();

                $child->setRelation('schedules', $eligibleSchedules);

                return $child;
            })
            ->filter(fn (Child $child): bool => $child->schedules->isNotEmpty())
            ->values();
    }

    public function getStatusItem(string $key): ?object
    {
        return \App\Models\MasterDataItem::query()
            ->where('key', $key)
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query) => $query
                ->where('key', 'status')
                ->where('is_active', true))
            ->first();
    }

    public function createSession(array $data, int $userId, array $childIds): VaccinationSession
    {
        return DB::transaction(function () use ($data, $userId, $childIds): VaccinationSession {
            $attributes = [
                'created_by_user_id' => $userId,
                'session_name' => trim($data['session_name']),
                'session_date' => $data['session_date'],
                'village_id' => $data['village_id'],
                'location' => trim($data['location']),
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'] ?? null,
                'status_value_id' => $data['status_value_id'],
                'notes' => $data['notes'] ?? null,
                'created_at' => now(),
            ];

            $this->addSessionTypeAttributes($attributes, $data);

            $session = VaccinationSession::query()->create($attributes);

            $this->syncVaccines($session, $data['vaccines']);
            $this->syncChildren($session, $childIds);
            $this->notifyEligibleParents($session);

            return $session;
        });
    }

    public function updateSession(
        VaccinationSession $session,
        array $data,
        array $childIds
    ): VaccinationSession {
        return DB::transaction(function () use ($session, $data, $childIds): VaccinationSession {
            $attributes = [
                'session_name' => trim($data['session_name']),
                'session_date' => $data['session_date'],
                'village_id' => $data['village_id'],
                'location' => trim($data['location']),
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'] ?? null,
                'status_value_id' => $data['status_value_id'],
                'notes' => $data['notes'] ?? null,
            ];

            $this->addSessionTypeAttributes($attributes, $data);

            $session->update($attributes);

            $this->syncVaccines($session, $data['vaccines']);
            $this->syncChildren($session, $childIds);

            return $session;
        });
    }

    public function getSessionForView(VaccinationSession $session): VaccinationSession
    {
        $session->loadMissing('vaccines');

        $session->load([
            'village:id,name',
            'creator:id,first_name,middle_name,last_name',
            'status:id,key,value,label',
            'vaccines.vaccine:vaccine_id,vaccine_name',
            'children.attendanceStatus:id,key,value,label',
            'children.child.guardian.user',
            'children.child.vaccinationRecords' => fn (HasMany $query) => $query
                ->where('session_id', $session->session_id)
                ->with('vaccine:vaccine_id,vaccine_name'),
        ]);
        $session->loadCount('children');
        $session->loadCount([
            'notifications as parents_notified_count' =>
                fn (Builder $query) => $query->whereNotNull('sent_at'),
        ]);

        return $session;
    }

    private function scheduleIsEligible(
        Child $child,
        VaccinationSchedule $schedule,
        Collection $records,
        Carbon $sessionDate,
        string $sessionType
    ): bool {
        $guideline = $schedule->guideline;

        if (
            ! $guideline
            || (int) $schedule->vaccine_id !== (int) $guideline->vaccine_id
            || (int) $schedule->dose_number !== (int) $guideline->dose_number
            || ! $child->date_of_birth
            || $schedule->completed_at
            || $schedule->status?->key === 'completed'
            || $schedule->isSkippedAt($sessionDate)
        ) {
            return false;
        }

        if (
            $guideline->target_sex !== null
            && strtolower((string) $guideline->target_sex)
                !== strtolower((string) $child->sexValue?->key)
        ) {
            return false;
        }

        $birthDate = Carbon::parse($child->date_of_birth)->startOfDay();
        $minimumAgeDate = $this->guidelineAgeDate(
            $birthDate,
            $guideline->minimum_age_days,
            $guideline->minimum_age_months
        );
        $maximumAgeDate = $this->guidelineAgeDate(
            $birthDate,
            $guideline->maximum_age_days,
            $guideline->maximum_age_months
        );

        if (
            ($minimumAgeDate && $sessionDate->lt($minimumAgeDate))
            || ($maximumAgeDate && $sessionDate->gt($maximumAgeDate))
        ) {
            return false;
        }

        $recommendedDate = $this->guidelineAgeDate(
            $birthDate,
            $guideline->recommended_age_days,
            $guideline->recommended_age_months
        );

        if (
            (! $minimumAgeDate && ! $recommendedDate)
            ||
            ($sessionType === 'routine' && ! $recommendedDate)
            || ($recommendedDate && $sessionDate->lt($recommendedDate))
        ) {
            return false;
        }

        if ($records->contains(fn ($record): bool =>
            (int) $record->vaccine_id === (int) $schedule->vaccine_id
            && (int) $record->dose_number === (int) $schedule->dose_number
        )) {
            return false;
        }

        if ((int) $schedule->dose_number > 1) {
            $intervalDays = $guideline->minimum_interval_days;
            $intervalMonths = $guideline->minimum_interval_months;

            if ($intervalDays === null && $intervalMonths === null) {
                return false;
            }

            $previousDose = $records
                ->filter(fn ($record): bool =>
                    (int) $record->vaccine_id === (int) $schedule->vaccine_id
                    && (int) $record->dose_number === (int) $schedule->dose_number - 1
                )
                ->sortByDesc('administered_at')
                ->first();

            $nextEligibleDate = $this->guidelineIntervalDate(
                $previousDose?->administered_at,
                $intervalDays,
                $intervalMonths
            );

            if (! $nextEligibleDate || $sessionDate->lt($nextEligibleDate)) {
                return false;
            }
        }

        return true;
    }

    private function notifyEligibleParents(VaccinationSession $session): void
    {
        $sessionChildren = $session->children()
            ->with('child.guardian')
            ->get();
        $guardiansByUser = $sessionChildren
            ->map(fn (SessionChild $sessionChild) => $sessionChild->child?->guardian)
            ->filter(fn ($guardian): bool => $guardian?->user_id !== null)
            ->unique('user_id')
            ->keyBy('user_id');

        if ($guardiansByUser->isEmpty()) {
            return;
        }

        $verifiedAddresses = UserAddress::query()
            ->whereIn('user_id', $guardiansByUser->keys())
            ->where('is_active', true)
            ->whereNull('ended_at')
            ->whereDate('assigned_at', '<=', today()->toDateString())
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('child_registrations')
                    ->whereColumn(
                        'child_registrations.parent_user_id',
                        'user_addresses.user_id'
                    )
                    ->whereColumn(
                        'child_registrations.ward_id',
                        'user_addresses.ward_id'
                    )
                    ->where('child_registrations.status', ChildRegistration::STATUS_VERIFIED)
                    ->whereNotNull('child_registrations.child_id')
                    ->whereNotNull('child_registrations.reviewed_at');
            })
            ->orderBy('user_id')
            ->orderByDesc('is_primary')
            ->orderByDesc('assigned_at')
            ->orderByDesc('address_id')
            ->get(['user_id', 'ward_id'])
            ->unique('user_id')
            ->keyBy('user_id');

        $sessionName = trim((string) $session->session_name) ?: 'Vaccination session';
        $sessionDate = $session->session_date?->format('d M Y') ?? 'the scheduled date';
        $message = $sessionName.' is scheduled for '.$sessionDate;

        if ($session->start_time) {
            $message .= ' at '.\Illuminate\Support\Carbon::parse($session->start_time)->format('g:i A');
        }

        if ($session->location) {
            $message .= ' at '.$session->location;
        }

        $wardName = $session->village()->value('name');
        $message .= ' in '.($wardName ?: 'your residential ward').'.';

        foreach ($guardiansByUser as $userId => $guardian) {
            $address = $verifiedAddresses->get($userId);
            if ((int) $address?->ward_id !== (int) $session->village_id) {
                continue;
            }

            $session->notifications()->firstOrCreate(
                ['user_id' => (int) $userId],
                [
                    'guardian_id' => (int) $guardian->getKey(),
                    'title_snapshot' => 'Upcoming vaccination session',
                    'message_snapshot' => $message,
                    'sent_at' => now(),
                    'created_at' => now(),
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

        $previousDoseDate = $previousDoseDate->copy()->startOfDay();

        if ($days !== null) {
            return $previousDoseDate->addDays($days);
        }

        return $months !== null
            ? $previousDoseDate->addMonthsNoOverflow($months)
            : null;
    }

    public function getSessionForEdit(VaccinationSession $session): VaccinationSession
    {
        $session->load([
            'vaccines:session_vaccine_id,session_id,vaccine_id,planned_quantity',
            'children:session_child_id,session_id,child_id,attendance_status_value_id,notes',
        ]);

        return $session;
    }

    public function hasProtectedChildren(VaccinationSession $session, array $childIds): bool
    {
        $removals = $session->children();
        if ($childIds !== []) {
            $removals->whereNotIn('child_id', $childIds);
        }

        return (clone $removals)
            ->where(fn (Builder $query) => $query
                ->whereNotNull('attendance_status_value_id')
                ->orWhereNotNull('notes'))
            ->exists();
    }

    private function sessionsQuery(Collection $wardIds, array $filters): Builder
    {
        return VaccinationSession::query()
            ->whereIn('village_id', $wardIds)
            ->with([
                'village:id,name',
                'status:id,key,value,label',
                'vaccines.vaccine:vaccine_id,vaccine_name',
            ])
            ->withCount('children')
            ->withCount([
                'notifications as parents_notified_count' =>
                    fn (Builder $query) => $query->whereNotNull('sent_at'),
            ])
            ->when(! empty($filters['search']), function (Builder $query) use ($filters): void {
                $search = trim($filters['search']);
                $sessionId = preg_replace('/^SES-?/i', '', $search);
                $query->where(function (Builder $query) use ($search, $sessionId): void {
                    if ($sessionId !== '' && ctype_digit($sessionId)) {
                        $query->where('session_id', (int) $sessionId)
                            ->orWhere('location', 'like', '%'.$search.'%')
                            ->orWhere('session_name', 'like', '%'.$search.'%');
                    } else {
                        $query->where('location', 'like', '%'.$search.'%')
                            ->orWhere('session_name', 'like', '%'.$search.'%');
                    }
                });
            })
            ->when(! empty($filters['village_id']), fn (Builder $query) => $query->where('village_id', $filters['village_id']))
            ->when(($filters['status'] ?? '') === 'planned', fn (Builder $query) => $query
                ->where(fn (Builder $statusQuery) => $statusQuery
                    ->whereNull('status_value_id')
                    ->orWhereHas('status', fn (Builder $itemQuery) => $itemQuery->where('key', 'planned'))))
            ->when(($filters['status'] ?? '') === 'completed', fn (Builder $query) => $query
                ->whereHas('status', fn (Builder $statusQuery) => $statusQuery->where('key', 'completed')))
            ->when(! empty($filters['date_from']), fn (Builder $query) => $query->whereDate('session_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn (Builder $query) => $query->whereDate('session_date', '<=', $filters['date_to']));
    }

    private function addSessionTypeAttributes(array &$attributes, array $data): void
    {
        $sessionType = $data['session_type'] ?? 'catch_up';
        if (
            $sessionType === 'routine'
            && (
                ! Schema::hasColumn('vaccination_sessions', 'session_type')
                || ! Schema::hasColumn('vaccination_sessions', 'milestone_age_months')
            )
        ) {
            throw ValidationException::withMessages([
                'session_type' => 'Routine vaccination sessions require the session-type database migration to be applied.',
            ]);
        }

        if (Schema::hasColumn('vaccination_sessions', 'session_type')) {
            $attributes['session_type'] = $sessionType;
        }

        if (Schema::hasColumn('vaccination_sessions', 'milestone_age_months')) {
            $attributes['milestone_age_months'] =
                ($data['session_type'] ?? 'catch_up') === 'routine'
                    ? ($data['milestone_age_months'] ?? null)
                    : null;
        }
    }

    private function syncVaccines(VaccinationSession $session, array $items): void
    {
        $session->vaccines()->delete();

        foreach ($items as $item) {
            SessionVaccine::query()->create([
                'session_id' => $session->session_id,
                'vaccine_id' => $item['vaccine_id'],
                'planned_quantity' => $item['planned_quantity'],
                'created_at' => now(),
            ]);
        }
    }

    private function syncChildren(VaccinationSession $session, array $childIds): void
    {
        $removals = $session->children();
        if ($childIds !== []) {
            $removals->whereNotIn('child_id', $childIds);
        }

        $removals->delete();

        foreach ($childIds as $childId) {
            SessionChild::query()->firstOrCreate(
                ['session_id' => $session->session_id, 'child_id' => $childId],
                ['created_at' => now()]
            );
        }
    }
}
