<?php

namespace App\Http\Controllers\Web;

use App\Models\Child;
use App\Models\User;
use App\Models\VaccinationSchedule;
use App\Models\Vaccine;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MyImmunizationScheduleController
{
    private const TABS = [
        'all' => 'All Schedules',
        'upcoming' => 'Upcoming',
        'due-overdue' => 'Due / Overdue',
        'defaulter-follow-up' => 'Defaulter / Follow-up',
    ];

    private const STATUSES = [
        'upcoming' => 'Upcoming',
        'due' => 'Due',
        'overdue' => 'Overdue',
        'completed' => 'Completed',
    ];

    public function index(Request $request): View
    {
        $this->authorizeHealthWorker($request);
        $wardIds = $this->activeWardIds($request->user());
        $filters = $this->validatedFilters($request, $wardIds);
        $villages = Ward::query()->whereIn('id', $wardIds)->orderBy('name')->get(['id', 'name']);
        $dueThrough = today()->addDays(30)->toDateString();
        $baseQuery = $this->scheduleBaseQuery($wardIds);

        $upcomingQuery = (clone $baseQuery)
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>', $dueThrough);
        $dueOverdueQuery = (clone $baseQuery)
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $dueThrough);
        $completedQuery = (clone $baseQuery)->whereNotNull('completed_at');
        $defaulterQuery = $this->defaulterScheduleQuery($wardIds);
        $upcomingCount = $upcomingQuery->count();
        $dueOverdueCount = $dueOverdueQuery->count();
        $completedCount = $completedQuery->count();
        $defaulterCount = $defaulterQuery->count();
        $followUpCount = $this->followUpChildCount($wardIds);

        $schedules = $this->filteredScheduleQuery($wardIds, $filters)
            ->with($this->scheduleRelations($wardIds))
            ->orderBy('schedule_id')
            ->paginate(5)
            ->withQueryString();

        return view('health-workers.immunization-monitoring.index', [
            'schedules' => $schedules,
            'villages' => $villages,
            'vaccines' => Vaccine::query()->where('is_active', true)->orderBy('vaccine_name')->get(['vaccine_id', 'vaccine_name']),
            'filters' => $filters,
            'tabs' => self::TABS,
            'statuses' => self::STATUSES,
            'stats' => [
                'upcoming' => $upcomingCount,
                'due_overdue' => $dueOverdueCount,
                'completed' => $completedCount,
                'follow_up' => $followUpCount,
            ],
            'tabCounts' => [
                'all' => (clone $baseQuery)->count(),
                'upcoming' => $upcomingCount,
                'due-overdue' => $dueOverdueCount,
                'defaulter-follow-up' => $defaulterCount,
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorizeHealthWorker($request);
        $wardIds = $this->activeWardIds($request->user());
        $filters = $this->validatedFilters($request, $wardIds);
        $schedules = $this->filteredScheduleQuery($wardIds, $filters)
            ->with($this->scheduleRelations($wardIds))
            ->orderBy('schedule_id');

        return response()->streamDownload(function () use ($schedules): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Schedule ID', 'Child ID', 'Child Name', 'Village', 'Vaccine', 'Dose', 'Due Date', 'Status', 'Last Record']);

            $schedules->chunkById(500, function ($chunk) use ($output): void {
                foreach ($chunk as $schedule) {
                    fputcsv($output, [
                        'SCH-'.str_pad((string) $schedule->schedule_id, 3, '0', STR_PAD_LEFT),
                        'CH-'.str_pad((string) $schedule->child?->child_id, 3, '0', STR_PAD_LEFT),
                        $this->csvCell($schedule->child?->full_name),
                        $this->csvCell($this->villageName($schedule)),
                        $this->csvCell($schedule->vaccine?->vaccine_name),
                        $schedule->dose_number,
                        $schedule->due_date?->format('d M Y') ?? '',
                        $this->scheduleStatus($schedule),
                        $schedule->latestRecord?->administered_at?->format('d M Y') ?? '',
                    ]);
                }
            }, 'schedule_id', 'schedule_id');

            fclose($output);
        }, 'immunization-schedules.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function edit(string $roleSlug, VaccinationSchedule $schedule, Request $request): View
    {
        $this->authorizeHealthWorker($request);
        $this->assertAssignedSchedule($schedule, $request->user());
        abort_if($schedule->completed_at, 404);
        $schedule->load(['child:child_id,full_name', 'vaccine:vaccine_id,vaccine_name']);

        return view('health-workers.immunization-monitoring.form', compact('schedule'));
    }

    public function update(string $roleSlug, VaccinationSchedule $schedule, Request $request): RedirectResponse
    {
        $this->authorizeHealthWorker($request);
        $this->assertAssignedSchedule($schedule, $request->user());
        abort_if($schedule->completed_at, 404);

        $validated = $request->validate([
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'reminder_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if (! empty($validated['reminder_date']) && empty($validated['due_date'])) {
            throw ValidationException::withMessages([
                'reminder_date' => 'Set a due date before scheduling a reminder.',
            ]);
        }

        if (! empty($validated['reminder_date']) && $validated['reminder_date'] > $validated['due_date']) {
            throw ValidationException::withMessages([
                'reminder_date' => 'The reminder date must be on or before the due date.',
            ]);
        }

        $schedule->update($validated);

        return redirect()
            ->route('role.my-immunization-monitoring.index')
            ->with('success', 'Vaccination schedule updated successfully.');
    }

    private function filteredScheduleQuery(Collection $wardIds, array $filters): Builder
    {
        $query = $this->scheduleBaseQuery($wardIds)
            ->when($filters['village_id'] !== '', fn (Builder $query) => $query
                ->whereHas('child.guardian', fn (Builder $guardianQuery) => $this->scopeGuardianToVillages(
                    $guardianQuery,
                    collect([(int) $filters['village_id']])
                )))
            ->when($filters['vaccine_id'] !== '', fn (Builder $query) => $query->where('vaccine_id', $filters['vaccine_id']))
            ->when($filters['date_from'] !== '', fn (Builder $query) => $query->whereDate('due_date', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn (Builder $query) => $query->whereDate('due_date', '<=', $filters['date_to']))
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $search = trim($filters['search']);
                $childId = preg_match('/^(?:CH-)?0*(\d+)$/i', $search, $matches)
                    ? (int) $matches[1]
                    : null;

                $query->whereHas('child', function (Builder $childQuery) use ($search, $childId): void {
                    $childQuery->where(function (Builder $matchQuery) use ($search, $childId): void {
                        $matchQuery->where('full_name', 'like', '%'.$search.'%');
                        if ($childId !== null) {
                            $matchQuery->orWhere('child_id', $childId);
                        }
                    });
                });
            });

        if ($filters['tab'] === 'upcoming') {
            $query->whereNull('completed_at')->whereNotNull('due_date')->whereDate('due_date', '>', today()->addDays(30));
        } elseif ($filters['tab'] === 'due-overdue') {
            $query->whereNull('completed_at')->whereNotNull('due_date')->whereDate('due_date', '<=', today()->addDays(30));
        } elseif ($filters['tab'] === 'defaulter-follow-up') {
            $query->whereIn('schedule_id', $this->defaulterScheduleQuery($wardIds)->select('schedule_id'));
        }

        if ($filters['status'] === 'upcoming') {
            $query->whereNull('completed_at')->whereNotNull('due_date')->whereDate('due_date', '>', today()->addDays(30));
        } elseif ($filters['status'] === 'due') {
            $query->whereNull('completed_at')->whereNotNull('due_date')
                ->whereDate('due_date', '>=', today())->whereDate('due_date', '<=', today()->addDays(30));
        } elseif ($filters['status'] === 'overdue') {
            $query->whereNull('completed_at')->whereNotNull('due_date')->whereDate('due_date', '<', today());
        } elseif ($filters['status'] === 'completed') {
            $query->whereNotNull('completed_at');
        }

        return $query;
    }

    private function scheduleBaseQuery(Collection $wardIds): Builder
    {
        return VaccinationSchedule::query()
            ->whereHas('child', fn (Builder $query) => $this->scopeChildToVillages($query, $wardIds));
    }

    private function defaulterScheduleQuery(Collection $wardIds): Builder
    {
        $followUpChildIds = DB::table('follow_up_logs')
            ->whereIn('child_id', $this->assignedChildIds($wardIds))
            ->whereNotNull('next_follow_up_date')
            ->whereDate('next_follow_up_date', '<=', today()->toDateString())
            ->select('child_id');

        return $this->scheduleBaseQuery($wardIds)
            ->whereNull('completed_at')
            ->where(function (Builder $query) use ($followUpChildIds): void {
                $query->where(function (Builder $overdueQuery): void {
                    $overdueQuery->whereNotNull('due_date')->whereDate('due_date', '<', today());
                })->orWhereIn('child_id', $followUpChildIds);
            });
    }

    private function followUpChildCount(Collection $wardIds): int
    {
        $overdueChildren = $this->scheduleBaseQuery($wardIds)
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today())
            ->select('child_id');
        $followUpChildren = DB::table('follow_up_logs')
            ->whereIn('child_id', $this->assignedChildIds($wardIds))
            ->whereNotNull('next_follow_up_date')
            ->whereDate('next_follow_up_date', '<=', today()->toDateString())
            ->select('child_id');

        return (int) DB::query()
            ->fromSub($overdueChildren->union($followUpChildren), 'children_to_follow_up')
            ->distinct()
            ->count('child_id');
    }

    private function scheduleRelations(Collection $wardIds): array
    {
        return [
            'child.guardian.ward:id,name',
            'child.guardian.user.userAddresses' => fn (HasMany $query) => $query
                ->whereIn('ward_id', $wardIds)
                ->where('is_active', true)
                ->whereNull('ended_at')
                ->with('ward:id,name'),
            'vaccine:vaccine_id,vaccine_name',
            'latestRecord',
        ];
    }

    private function scheduleStatus(VaccinationSchedule $schedule): string
    {
        if ($schedule->completed_at) {
            return 'Completed';
        }
        if (! $schedule->due_date) {
            return 'Scheduled';
        }
        if ($schedule->due_date->lt(today())) {
            return 'Overdue';
        }
        if ($schedule->due_date->lte(today()->addDays(30))) {
            return 'Due';
        }

        return 'Upcoming';
    }

    private function villageName(VaccinationSchedule $schedule): string
    {
        $guardian = $schedule->child?->guardian;

        return $guardian?->user?->userAddresses?->first()?->ward?->name
            ?? $guardian?->ward?->name
            ?? '—';
    }

    private function validatedFilters(Request $request, Collection $wardIds): array
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'village_id' => ['nullable', 'integer', Rule::in($wardIds->all())],
            'vaccine_id' => ['nullable', 'integer', Rule::exists('vaccines', 'vaccine_id')],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'tab' => ['nullable', Rule::in(array_keys(self::TABS))],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        return [
            'search' => $validated['search'] ?? '',
            'village_id' => $validated['village_id'] ?? '',
            'vaccine_id' => $validated['vaccine_id'] ?? '',
            'status' => $validated['status'] ?? '',
            'tab' => $validated['tab'] ?? 'all',
            'date_from' => $validated['date_from'] ?? '',
            'date_to' => $validated['date_to'] ?? '',
        ];
    }

    private function assertAssignedSchedule(VaccinationSchedule $schedule, User $user): void
    {
        $wardIds = $this->activeWardIds($user);
        abort_unless(
            $this->scheduleBaseQuery($wardIds)->whereKey($schedule->getKey())->exists(),
            404
        );
    }

    private function scopeChildToVillages(Builder $query, Collection $wardIds): Builder
    {
        return $query->whereHas('guardian', fn (Builder $guardianQuery) => $this->scopeGuardianToVillages($guardianQuery, $wardIds));
    }

    private function scopeGuardianToVillages(Builder $query, Collection $wardIds): Builder
    {
        return $query->whereIn('ward_id', $wardIds)
            ->orWhereHas('user.userAddresses', fn (Builder $addressQuery) => $addressQuery
                ->whereIn('ward_id', $wardIds)
                ->where('is_active', true)
                ->whereNull('ended_at'));
    }

    private function assignedChildIds(Collection $wardIds): Builder
    {
        return Child::query()
            ->whereHas('guardian', fn (Builder $query) => $this->scopeGuardianToVillages($query, $wardIds))
            ->select('children.child_id');
    }

    private function activeWardIds(User $user): Collection
    {
        return $user->activeHealthWorkerAssignments()->pluck('ward_id')->unique()->values();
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
