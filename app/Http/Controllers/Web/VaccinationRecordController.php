<?php

namespace App\Http\Controllers\Web;

use App\Models\Child;
use App\Models\User;
use App\Models\VaccinationRecord;
use App\Models\VaccinationSchedule;
use App\Models\VaccinationSession;
use App\Models\Vaccine;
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

class VaccinationRecordController
{
    public function create(Request $request): View
    {
        $this->authorizeHealthWorker($request);
        $wardIds = $this->activeWardIds($request->user());
        $children = $this->assignedChildrenQuery($wardIds)
            ->with([
                'guardian.ward',
                'guardian.user.userAddresses' => fn (HasMany $query) => $query
                    ->whereIn('ward_id', $wardIds)
                    ->where('is_active', true)
                    ->whereNull('ended_at')
                    ->with('ward'),
            ])
            ->orderBy('full_name')
            ->get()
            ->map(function (Child $child): array {
                $guardian = $child->guardian;
                $activeAddress = $guardian?->user?->userAddresses?->first();

                return [
                    'id' => $child->child_id,
                    'name' => $child->full_name,
                    'village' => $activeAddress?->ward?->name ?? $guardian?->ward?->name ?? '—',
                    'guardian' => $guardian?->full_name ?: $guardian?->user?->name ?: 'Not recorded',
                ];
            });
        $vaccines = Vaccine::query()
            ->where('is_active', true)
            ->whereIn('vaccine_id', DB::table('vaccine_stock_batches as batches')
                ->join('vaccine_stock as stock', 'stock.batch_id', '=', 'batches.batch_id')
                ->whereDate('batches.expiry_date', '>=', today())
                ->where(function ($query): void {
                    $query->whereNull('batches.received_date')
                        ->orWhereDate('batches.received_date', '<=', today());
                })
                ->where('stock.quantity_on_hand', '>', 0)
                ->select('batches.vaccine_id'))
            ->orderBy('vaccine_name')
            ->get(['vaccine_id', 'vaccine_name']);
        $sessions = VaccinationSession::query()
            ->whereIn('village_id', $wardIds)
            ->whereDate('session_date', '<=', today())
            ->with('village:id,name')
            ->orderByDesc('session_date')
            ->limit(100)
            ->get(['session_id', 'session_name', 'session_date', 'village_id']);

        return view('health-workers.vaccination-records.create', [
            'children' => $children,
            'vaccines' => $vaccines,
            'sessions' => $sessions,
            'workerName' => $request->user()->name,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeHealthWorker($request);
        $validated = $request->validate([
            'child_id' => ['required', 'integer', Rule::exists('children', 'child_id')],
            'session_id' => ['nullable', 'integer', Rule::exists('vaccination_sessions', 'session_id')],
            'vaccine_id' => [
                'required',
                'integer',
                Rule::exists('vaccines', 'vaccine_id')->where('is_active', true),
            ],
            'dose_number' => ['required', 'integer', 'between:1,10'],
            'administered_at' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $wardIds = $this->activeWardIds($request->user());
        $child = $this->assignedChildrenQuery($wardIds)
            ->with([
                'guardian.ward',
                'guardian.user.userAddresses' => fn (HasMany $query) => $query
                    ->whereIn('ward_id', $wardIds)
                    ->where('is_active', true)
                    ->whereNull('ended_at'),
            ])
            ->whereKey($validated['child_id'])
            ->firstOrFail();
        $guardian = $child->guardian;
        $activeAddress = $guardian?->user?->userAddresses?->first();
        $childWardId = $wardIds->contains($guardian?->ward_id)
            ? (int) $guardian->ward_id
            : $activeAddress?->ward_id;

        if (! $childWardId) {
            abort(404);
        }

        if (! empty($validated['session_id'])) {
            $sessionMatchesChild = VaccinationSession::query()
                ->whereKey($validated['session_id'])
                ->where('village_id', $childWardId)
                ->whereDate('session_date', $validated['administered_at'])
                ->exists();

            if (! $sessionMatchesChild) {
                throw ValidationException::withMessages([
                    'session_id' => 'Select a session from the child’s village on the date given.',
                ]);
            }
        }

        DB::transaction(function () use ($validated, $request, $child): void {
            Child::query()
                ->whereKey($child->child_id)
                ->lockForUpdate()
                ->firstOrFail();

            $duplicateDose = VaccinationRecord::query()
                ->where('child_id', $child->child_id)
                ->where('vaccine_id', $validated['vaccine_id'])
                ->where('dose_number', $validated['dose_number'])
                ->exists();

            if ($duplicateDose) {
                throw ValidationException::withMessages([
                    'dose_number' => 'This dose is already recorded for the selected child and vaccine.',
                ]);
            }

            $stock = DB::table('vaccine_stock')
                ->join('vaccine_stock_batches', 'vaccine_stock.batch_id', '=', 'vaccine_stock_batches.batch_id')
                ->where('vaccine_stock_batches.vaccine_id', $validated['vaccine_id'])
                ->whereDate('vaccine_stock_batches.expiry_date', '>=', $validated['administered_at'])
                ->where(function ($query) use ($validated): void {
                    $query->whereNull('vaccine_stock_batches.received_date')
                        ->orWhereDate('vaccine_stock_batches.received_date', '<=', $validated['administered_at']);
                })
                ->where('vaccine_stock.quantity_on_hand', '>', 0)
                ->orderBy('vaccine_stock_batches.expiry_date')
                ->lockForUpdate()
                ->first([
                    'vaccine_stock.stock_id',
                    'vaccine_stock.batch_id',
                ]);

            if (! $stock) {
                throw ValidationException::withMessages([
                    'vaccine_id' => 'There is no in-date stock available for this vaccine.',
                ]);
            }

            $updated = DB::table('vaccine_stock')
                ->where('stock_id', $stock->stock_id)
                ->where('quantity_on_hand', '>', 0)
                ->decrement('quantity_on_hand', 1, ['updated_at' => now()]);

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'vaccine_id' => 'Stock changed before this record could be saved. Please try again.',
                ]);
            }

            $schedule = VaccinationSchedule::query()
                ->where('child_id', $child->child_id)
                ->where('vaccine_id', $validated['vaccine_id'])
                ->where('dose_number', $validated['dose_number'])
                ->lockForUpdate()
                ->first();

            VaccinationRecord::query()->create([
                'child_id' => $child->child_id,
                'vaccine_id' => $validated['vaccine_id'],
                'schedule_id' => $schedule?->schedule_id,
                'session_id' => $validated['session_id'] ?? null,
                'dose_number' => $validated['dose_number'],
                'batch_id' => $stock->batch_id,
                'administered_at' => $validated['administered_at'],
                'administered_by_user_id' => $request->user()->getKey(),
                'created_at' => now(),
            ]);

            if ($schedule && ! $schedule->completed_at) {
                $schedule->update(['completed_at' => $validated['administered_at']]);
            }
        });

        return redirect()
            ->route('role.vaccination-records.index')
            ->with('success', 'Vaccination record saved successfully.');
    }

    public function index(Request $request): View
    {
        $this->authorizeHealthWorker($request);
        $filters = $this->validatedFilters($request);
        $wardIds = $this->activeWardIds($request->user());
        $records = $this->recordsQuery($wardIds, $filters)
            ->with([
                'child.guardian.ward',
                'child.guardian.user.userAddresses' => fn (HasMany $query) => $query
                    ->whereIn('ward_id', $wardIds)
                    ->where('is_active', true)
                    ->whereNull('ended_at')
                    ->with('ward'),
                'vaccine',
                'administeredBy',
            ])
            ->orderByDesc('administered_at')
            ->orderByDesc('record_id')
            ->paginate(10)
            ->withQueryString();

        $assignedVillages = $request->user()
            ->activeHealthWorkerAssignments()
            ->with('ward:id,name')
            ->get()
            ->pluck('ward')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();
        $vaccines = Vaccine::query()
            ->orderBy('vaccine_name')
            ->get(['vaccine_id', 'vaccine_name']);

        $assignedRecords = $this->recordsQuery($wardIds, []);

        return view('health-workers.vaccination-records.index', [
            'records' => $records,
            'assignedVillages' => $assignedVillages,
            'vaccines' => $vaccines,
            'filters' => $filters,
            'stats' => [
                'total' => (clone $assignedRecords)->count(),
                'today' => (clone $assignedRecords)->whereDate('administered_at', today())->count(),
                'this_month' => (clone $assignedRecords)
                    ->whereBetween('administered_at', [now()->startOfMonth(), now()->endOfMonth()])
                    ->count(),
                'villages' => $assignedVillages->count(),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorizeHealthWorker($request);
        $filters = $this->validatedFilters($request);
        $wardIds = $this->activeWardIds($request->user());
        $records = $this->recordsQuery($wardIds, $filters)
            ->with([
                'child.guardian.ward',
                'child.guardian.user.userAddresses' => fn (HasMany $query) => $query
                    ->whereIn('ward_id', $wardIds)
                    ->where('is_active', true)
                    ->whereNull('ended_at')
                    ->with('ward'),
                'vaccine',
                'administeredBy',
            ])
            ->orderByDesc('administered_at')
            ->get();

        return response()->streamDownload(function () use ($records): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Child ID', 'Child Name', 'Village', 'Vaccine', 'Dose', 'Date Given', 'Health Worker', 'Status']);

            foreach ($records as $record) {
                $activeAddress = $record->child?->guardian?->user?->userAddresses?->first();

                fputcsv($output, [
                    'CH-'.str_pad((string) $record->child_id, 5, '0', STR_PAD_LEFT),
                    $record->child?->full_name ?? '',
                    $activeAddress?->ward?->name ?? $record->child?->guardian?->ward?->name ?? '',
                    $record->vaccine?->vaccine_name ?? '',
                    $record->dose_number ?? '',
                    $record->administered_at?->format('d M Y') ?? '',
                    $record->administeredBy?->name ?? '',
                    $record->verified_by_user_id ? 'Verified' : 'Completed',
                ]);
            }

            fclose($output);
        }, 'cbims-vaccination-records.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function recordsQuery(Collection $wardIds, array $filters): Builder
    {
        return VaccinationRecord::query()
            ->whereHas('child.guardian', function (Builder $query) use ($wardIds, $filters): void {
                $query->whereIn('ward_id', $wardIds)
                    ->orWhereHas('user.userAddresses', fn (Builder $addressQuery) => $addressQuery
                        ->whereIn('ward_id', $wardIds)
                        ->where('is_active', true)
                        ->whereNull('ended_at'));

                if (! empty($filters['ward_id'])) {
                    $query->where(function (Builder $villageQuery) use ($filters): void {
                        $villageQuery->where('ward_id', $filters['ward_id'])
                            ->orWhereHas('user.userAddresses', fn (Builder $addressQuery) => $addressQuery
                                ->where('ward_id', $filters['ward_id'])
                                ->where('is_active', true)
                                ->whereNull('ended_at'));
                    });
                }

            })
            ->when(! empty($filters['search']), function (Builder $query) use ($filters): void {
                $search = trim($filters['search']);
                $childId = preg_replace('/\D+/', '', $search);

                $query->whereHas('child', function (Builder $childQuery) use ($search, $childId): void {
                    $childQuery->where('full_name', 'like', '%'.$search.'%');

                    if ($childId !== '') {
                        $childQuery->orWhere('child_id', (int) $childId);
                    }
                });
            })
            ->when(! empty($filters['vaccine_id']), fn (Builder $query) => $query->where('vaccine_id', $filters['vaccine_id']))
            ->when(($filters['status'] ?? '') === 'verified', fn (Builder $query) => $query->whereNotNull('verified_by_user_id'))
            ->when(($filters['status'] ?? '') === 'recorded', fn (Builder $query) => $query->whereNull('verified_by_user_id'))
            ->when(! empty($filters['date_from']), fn (Builder $query) => $query->whereDate('administered_at', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn (Builder $query) => $query->whereDate('administered_at', '<=', $filters['date_to']));
    }

    private function assignedChildrenQuery(Collection $wardIds): Builder
    {
        return Child::query()->whereHas('guardian', fn (Builder $query) => $query
            ->whereIn('ward_id', $wardIds)
            ->orWhereHas('user.userAddresses', fn (Builder $addressQuery) => $addressQuery
                ->whereIn('ward_id', $wardIds)
                ->where('is_active', true)
                ->whereNull('ended_at')));
    }

    private function activeWardIds(User $user): Collection
    {
        return $user->activeHealthWorkerAssignments()
            ->pluck('ward_id')
            ->unique()
            ->values();
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'ward_id' => ['nullable', 'integer'],
            'vaccine_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:verified,recorded'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
    }

    private function authorizeHealthWorker(Request $request): void
    {
        $activeRole = $request->attributes->get('activeRole');

        abort_unless($activeRole && Str::slug($activeRole->name) === 'health-worker', 403);
    }
}
