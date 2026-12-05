<?php

namespace App\Http\Controllers\Web;

use App\Models\Child;
use App\Models\MasterDataItem;
use App\Models\SessionChild;
use App\Models\SessionVaccine;
use App\Models\User;
use App\Models\VaccinationSession;
use App\Models\Vaccine;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MyVaccinationSessionController
{
    private const STATUSES = [
        'planned' => 'Planned',
        'completed' => 'Completed',
    ];

    public function index(Request $request): View
    {
        $this->authorizeHealthWorker($request);
        $wardIds = $this->activeWardIds($request->user());
        $filters = $this->validatedFilters($request);
        $villages = Ward::query()->whereIn('id', $wardIds)->orderBy('name')->get(['id', 'name']);
        $sessions = $this->sessionsQuery($wardIds, $filters)
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->orderBy('session_id')
            ->paginate(6)
            ->withQueryString();
        $baseSessions = VaccinationSession::query()->whereIn('village_id', $wardIds);

        return view('health-workers.vaccination-sessions.index', [
            'sessions' => $sessions,
            'villages' => $villages,
            'filters' => $filters + ['search' => '', 'village_id' => '', 'status' => '', 'date_from' => '', 'date_to' => ''],
            'statuses' => self::STATUSES,
            'stats' => [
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
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorizeHealthWorker($request);

        return view('health-workers.vaccination-sessions.form', [
            'session' => null,
            'villages' => $this->assignedVillages($request->user()),
            'vaccines' => $this->activeVaccines(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function eligibleChildren(Request $request): JsonResponse
    {
        $this->authorizeHealthWorker($request);
        $validated = $request->validate([
            'village_id' => ['required', 'integer', Rule::exists('wards', 'id')],
            'session_date' => ['required', 'date_format:Y-m-d'],
            'vaccine_ids' => ['required', 'array', 'min:1', 'max:20'],
            'vaccine_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('vaccines', 'vaccine_id')->where('is_active', true),
            ],
            'session_id' => ['nullable', 'integer', Rule::exists('vaccination_sessions', 'session_id')],
        ]);
        $this->assertAssignedVillage($validated['village_id'], $this->activeWardIds($request->user()));

        $existingChildIds = [];
        if (! empty($validated['session_id'])) {
            $session = VaccinationSession::query()->findOrFail($validated['session_id']);
            $this->assertEditableSession($session, $request->user());
            $existingChildIds = $session->children()->pluck('child_id')->all();
        }

        $children = $this->eligibleChildrenFor(
            (int) $validated['village_id'],
            $validated['vaccine_ids'],
            $validated['session_date'],
            $existingChildIds
        );

        return response()->json([
            'children' => $children->map(fn (Child $child): array => [
                'id' => (string) $child->child_id,
                'name' => $child->full_name,
                'age' => $child->date_of_birth?->age,
                'guardian' => $child->guardian?->full_name ?: $child->guardian?->user?->name ?: '—',
                'vaccines' => $child->schedules->pluck('vaccine.vaccine_name')->filter()->unique()->values(),
                'already_linked' => in_array((int) $child->child_id, array_map('intval', $existingChildIds), true),
            ])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeHealthWorker($request);
        $validated = $this->validateSession($request);
        $wardIds = $this->activeWardIds($request->user());

        $this->assertAssignedVillage($validated['village_id'], $wardIds);
        $eligibleChildIds = $this->validatedEligibleChildIds($validated);
        $plannedStatus = $this->statusItem('planned');

        $session = DB::transaction(function () use ($validated, $request, $plannedStatus, $eligibleChildIds): VaccinationSession {
            $session = VaccinationSession::query()->create([
                'created_by_user_id' => $request->user()->getKey(),
                'session_name' => trim($validated['session_name']),
                'session_date' => $validated['session_date'],
                'village_id' => $validated['village_id'],
                'location' => trim($validated['location']),
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'] ?? null,
                'status_value_id' => $plannedStatus->getKey(),
                'notes' => $validated['notes'] ?? null,
                'created_at' => now(),
            ]);

            $this->syncVaccines($session, $validated['vaccines']);
            $this->syncChildren($session, $eligibleChildIds);

            return $session;
        });

        return redirect()
            ->route('role.my-vaccination-sessions.show', ['session' => $session])
            ->with('success', 'Vaccination session created successfully.');
    }

    public function show(string $roleSlug, VaccinationSession $session, Request $request): View
    {
        $this->authorizeHealthWorker($request);
        $this->assertSessionAssigned($session, $request->user());
        $session->load([
            'village:id,name',
            'creator:id,first_name,middle_name,last_name',
            'status:id,key,value,label',
            'vaccines.vaccine:vaccine_id,vaccine_name',
            'children.child.guardian.user',
        ]);
        $session->loadCount('children');
        $session->loadCount([
            'notifications as parents_notified_count' => fn (Builder $query) => $query->whereNotNull('sent_at'),
        ]);

        return view('health-workers.vaccination-sessions.show', compact('session'));
    }

    public function edit(string $roleSlug, VaccinationSession $session, Request $request): View
    {
        $this->authorizeHealthWorker($request);
        $this->assertEditableSession($session, $request->user());
        $session->load([
            'vaccines:session_vaccine_id,session_id,vaccine_id,planned_quantity',
            'children:session_child_id,session_id,child_id,attendance_status_value_id,notes',
        ]);

        return view('health-workers.vaccination-sessions.form', [
            'session' => $session,
            'villages' => $this->assignedVillages($request->user()),
            'vaccines' => $this->activeVaccines(),
            'statuses' => self::STATUSES,
        ]);
    }

    public function update(string $roleSlug, VaccinationSession $session, Request $request): RedirectResponse
    {
        $this->authorizeHealthWorker($request);
        $this->assertEditableSession($session, $request->user());
        $validated = $this->validateSession($request, true);
        $this->assertAssignedVillage($validated['village_id'], $this->activeWardIds($request->user()));
        $eligibleChildIds = $this->validatedEligibleChildIds($validated, $session);

        if ($validated['status'] === 'completed' && $validated['session_date'] > today()->toDateString()) {
            throw ValidationException::withMessages([
                'status' => 'A future session cannot be marked completed.',
            ]);
        }

        $status = $this->statusItem($validated['status']);

        DB::transaction(function () use ($session, $validated, $status, $eligibleChildIds): void {
            $session->update([
                'session_name' => trim($validated['session_name']),
                'session_date' => $validated['session_date'],
                'village_id' => $validated['village_id'],
                'location' => trim($validated['location']),
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'] ?? null,
                'status_value_id' => $status->getKey(),
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->syncVaccines($session, $validated['vaccines']);
            $this->syncChildren($session, $eligibleChildIds);
        });

        return redirect()
            ->route('role.my-vaccination-sessions.show', ['session' => $session])
            ->with('success', 'Vaccination session updated successfully.');
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorizeHealthWorker($request);
        $filters = $this->validatedFilters($request);
        $sessions = $this->sessionsQuery($this->activeWardIds($request->user()), $filters)
            ->orderBy('session_date')
            ->orderBy('session_id');

        return response()->streamDownload(function () use ($sessions): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Session ID', 'Village', 'Date', 'Start Time', 'Location', 'Vaccines', 'Eligible Children', 'Parents Notified', 'Status']);

            $sessions->chunkById(500, function ($chunk) use ($output): void {
                foreach ($chunk as $session) {
                    fputcsv($output, [
                        'SES-'.str_pad((string) $session->session_id, 3, '0', STR_PAD_LEFT),
                        $this->csvCell($session->village?->name),
                        $session->session_date?->format('d M Y'),
                        $session->start_time ? substr($session->start_time, 0, 5) : '',
                        $this->csvCell($session->location),
                        $this->csvCell($session->vaccines->pluck('vaccine.vaccine_name')->filter()->join(', ')),
                        $session->children_count,
                        $session->parents_notified_count,
                        $this->statusLabel($session),
                    ]);
                }
            }, 'session_id', 'session_id');

            fclose($output);
        }, 'my-vaccination-sessions.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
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
                'notifications as parents_notified_count' => fn (Builder $query) => $query->whereNotNull('sent_at'),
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
                ->where(function (Builder $statusQuery): void {
                    $statusQuery->whereNull('status_value_id')
                        ->orWhereHas('status', fn (Builder $itemQuery) => $itemQuery->where('key', 'planned'));
                }))
            ->when(($filters['status'] ?? '') === 'completed', fn (Builder $query) => $query
                ->whereHas('status', fn (Builder $statusQuery) => $statusQuery->where('key', 'completed')))
            ->when(! empty($filters['date_from']), fn (Builder $query) => $query->whereDate('session_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn (Builder $query) => $query->whereDate('session_date', '<=', $filters['date_to']));
    }

    private function validateSession(Request $request, bool $updating = false): array
    {
        $rules = [
            'session_name' => ['required', 'string', 'max:150'],
            'village_id' => ['required', 'integer', Rule::exists('wards', 'id')],
            'location' => ['required', 'string', 'max:255'],
            'session_date' => $updating
                ? ['required', 'date_format:Y-m-d']
                : ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'vaccines' => ['required', 'array', 'min:1', 'max:20'],
            'vaccines.*.vaccine_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('vaccines', 'vaccine_id')->where('is_active', true),
            ],
            'vaccines.*.planned_quantity' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'children' => ['nullable', 'array', 'max:1000'],
            'children.*' => ['required', 'integer', 'distinct', Rule::exists('children', 'child_id')],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        if ($updating) {
            $rules['status'] = ['required', Rule::in(array_keys(self::STATUSES))];
        }

        return $request->validate($rules);
    }

    private function statusItem(string $key): MasterDataItem
    {
        $status = MasterDataItem::query()
            ->where('key', $key)
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'status')->where('is_active', true))
            ->first();

        abort_unless($status, 500, 'The '.$key.' vaccination session status is not configured.');

        return $status;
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

    /**
     * @return EloquentCollection<int, Child>
     */
    private function eligibleChildrenFor(int $wardId, array $vaccineIds, string $sessionDate, array $existingChildIds = []): EloquentCollection
    {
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

    private function validatedEligibleChildIds(array $validated, ?VaccinationSession $session = null): array
    {
        $existingChildIds = $session?->children()->pluck('child_id')->all() ?? [];
        $eligibleChildIds = $this->eligibleChildrenFor(
            (int) $validated['village_id'],
            array_column($validated['vaccines'], 'vaccine_id'),
            $validated['session_date'],
            $existingChildIds
        )->pluck('child_id')->map(fn ($id): int => (int) $id)->all();
        $selectedChildIds = array_map('intval', $validated['children'] ?? []);

        if (array_diff($selectedChildIds, $eligibleChildIds) !== []) {
            throw ValidationException::withMessages([
                'children' => 'Choose only children eligible for the selected vaccines in this village.',
            ]);
        }

        return array_values(array_unique($selectedChildIds));
    }

    private function syncChildren(VaccinationSession $session, array $childIds): void
    {
        $removals = $session->children();
        if ($childIds !== []) {
            $removals->whereNotIn('child_id', $childIds);
        }

        $protectedChildren = (clone $removals)
            ->where(fn (Builder $query) => $query
                ->whereNotNull('attendance_status_value_id')
                ->orWhereNotNull('notes'))
            ->exists();

        if ($protectedChildren) {
            throw ValidationException::withMessages([
                'children' => 'Children with attendance details or notes cannot be removed from a session.',
            ]);
        }

        $removals->delete();

        foreach ($childIds as $childId) {
            SessionChild::query()->firstOrCreate(
                ['session_id' => $session->session_id, 'child_id' => $childId],
                ['created_at' => now()]
            );
        }
    }

    private function assignedVillages(User $user): Collection
    {
        return Ward::query()
            ->whereIn('id', $this->activeWardIds($user))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function activeVaccines(): Collection
    {
        return Vaccine::query()
            ->where('is_active', true)
            ->orderBy('vaccine_name')
            ->get(['vaccine_id', 'vaccine_name']);
    }

    private function activeWardIds(User $user): Collection
    {
        return $user->activeHealthWorkerAssignments()->pluck('ward_id')->unique()->values();
    }

    private function assertAssignedVillage(int $wardId, Collection $wardIds): void
    {
        if (! $wardIds->contains($wardId)) {
            throw ValidationException::withMessages([
                'village_id' => 'Select one of your currently assigned villages.',
            ]);
        }
    }

    private function assertSessionAssigned(VaccinationSession $session, User $user): void
    {
        abort_unless($this->activeWardIds($user)->contains($session->village_id), 404);
    }

    private function assertEditableSession(VaccinationSession $session, User $user): void
    {
        $this->assertSessionAssigned($session, $user);
        abort_unless((int) $session->created_by_user_id === (int) $user->getKey(), 404);
        abort_unless($session->status?->key !== 'completed', 404);
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'village_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);
    }

    private function statusLabel(VaccinationSession $session): string
    {
        $status = $session->status;

        return $status?->label ?: $status?->value ?: ($status?->key ? Str::headline($status->key) : 'Planned');
    }

    private function csvCell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^\s*[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }

    private function authorizeHealthWorker(Request $request): void
    {
        $activeRole = $request->attributes->get('activeRole');

        abort_unless($activeRole && Str::slug($activeRole->name) === 'health-worker', 403);
    }
}
