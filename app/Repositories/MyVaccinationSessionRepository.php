<?php

namespace App\Repositories;

use App\Contracts\MyVaccinationSessionInterface;
use App\Models\Child;
use App\Models\SessionChild;
use App\Models\SessionVaccine;
use App\Models\User;
use App\Models\VaccinationSession;
use App\Models\Vaccine;
use App\Models\Ward;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
        string $sessionDate,
        array $existingChildIds = []
    ): EloquentCollection {
        $scheduleQuery = static fn (Builder|HasMany $query) => $query
            ->whereIn('vaccine_id', $vaccineIds)
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $sessionDate);

        return Child::query()
            ->whereHas('guardian', fn (Builder $query) => $query
                ->where('ward_id', $wardId)
                ->orWhereHas('user.userAddresses', fn (Builder $addressQuery) => $addressQuery
                    ->where('ward_id', $wardId)
                    ->where('is_active', true)
                    ->whereNull('ended_at')))
            ->where(function (Builder $query) use ($scheduleQuery, $existingChildIds): void {
                $query->whereHas('schedules', $scheduleQuery);
                if ($existingChildIds !== []) {
                    $query->orWhereIn('children.child_id', $existingChildIds);
                }
            })
            ->with([
                'guardian:guardian_id,user_id,full_name',
                'guardian.user:id,first_name,middle_name,last_name',
                'schedules' => fn (HasMany $query) => $scheduleQuery($query)
                    ->with('vaccine:vaccine_id,vaccine_name'),
            ])
            ->orderBy('full_name')
            ->get(['child_id', 'guardian_id', 'full_name', 'date_of_birth']);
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
            $session = VaccinationSession::query()->create([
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
            ]);

            $this->syncVaccines($session, $data['vaccines']);
            $this->syncChildren($session, $childIds);

            return $session;
        });
    }

    public function updateSession(
        VaccinationSession $session,
        array $data,
        array $childIds
    ): VaccinationSession {
        return DB::transaction(function () use ($session, $data, $childIds): VaccinationSession {
            $session->update([
                'session_name' => trim($data['session_name']),
                'session_date' => $data['session_date'],
                'village_id' => $data['village_id'],
                'location' => trim($data['location']),
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'] ?? null,
                'status_value_id' => $data['status_value_id'],
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncVaccines($session, $data['vaccines']);
            $this->syncChildren($session, $childIds);

            return $session;
        });
    }

    public function getSessionForView(VaccinationSession $session): VaccinationSession
    {
        $session->loadMissing('vaccines');
        $vaccineIds = $session->vaccines->pluck('vaccine_id');

        $session->load([
            'village:id,name',
            'creator:id,first_name,middle_name,last_name',
            'status:id,key,value,label',
            'vaccines.vaccine:vaccine_id,vaccine_name',
            'children.attendanceStatus:id,key,value,label',
            'children.child.guardian.user',
            'children.child.schedules' => fn (HasMany $query) => $query
                ->whereIn('vaccine_id', $vaccineIds)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<=', $session->session_date->toDateString()),
            'children.child.schedules.vaccine:vaccine_id,vaccine_name',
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
