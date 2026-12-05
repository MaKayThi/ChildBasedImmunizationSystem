<?php

namespace App\Http\Controllers\Web;

use App\Models\Child;
use App\Models\ChildRegistration;
use App\Models\Guardian;
use App\Models\HealthWorkerAssignment;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Township;
use App\Models\UserAddress;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChildManagementController
{
    private const GUARDIAN_RELATIONSHIPS = ['Mother', 'Father', 'Parent', 'Grandparent', 'Sibling', 'Other'];

    public function index(Request $request): View
    {
        $this->authorizeHealthWorker($request);
        $wardIds = $this->activeWardIds($request);
        $tab = $request->input('tab', 'children');
        $allowedStatuses = $tab === 'children'
            ? ['up_to_date', 'due', 'overdue']
            : [ChildRegistration::STATUS_PENDING, ChildRegistration::STATUS_CORRECTION_REQUESTED];
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['pending', 'children'])],
            'search' => ['nullable', 'string', 'max:100'],
            'ward_id' => ['nullable', 'integer', Rule::in($wardIds->all())],
            'status' => ['nullable', Rule::in($allowedStatuses)],
            'gender_id' => [
                'nullable',
                'integer',
                Rule::exists('master_data_items', 'id')->where(function ($query): void {
                    $query->where('is_active', true)->whereIn(
                        'master_data_category_id',
                        MasterDataCategory::query()->where('key', 'gender')->select('id')
                    );
                }),
            ],
            'submitted_date' => ['nullable', 'date'],
        ]);
        $tab = $filters['tab'] ?? 'children';
        $villages = $this->assignedWards($wardIds);
        $today = today()->toDateString();
        $dueThrough = today()->addDays(30)->toDateString();
        $overdueSchedule = static fn (Builder $query): Builder => $query
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today);
        $dueSchedule = static fn (Builder $query): Builder => $query
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', $today)
            ->whereDate('due_date', '<=', $dueThrough);
        $assignedChildren = $this->assignedChildrenQuery($wardIds);

        if ($tab === 'children') {
            $childrenQuery = (clone $assignedChildren)
                ->with([
                    'guardian.user.userAddresses' => fn (HasMany $query) => $query
                        ->whereIn('ward_id', $wardIds)
                        ->where('is_active', true)
                        ->whereNull('ended_at')
                        ->with('ward'),
                    'guardian.ward',
                    'sexValue',
                ])
                ->withCount([
                    'schedules as overdue_schedule_count' => $overdueSchedule,
                    'schedules as due_schedule_count' => $dueSchedule,
                ]);

            if (! empty($filters['search'])) {
                $search = trim($filters['search']);
                $childId = preg_match('/^(?:CH-)?0*(\d+)$/i', $search, $matches)
                    ? (int) $matches[1]
                    : null;
                $childrenQuery->where(function (Builder $query) use ($search, $childId): void {
                    $query->where('full_name', 'like', "%{$search}%");
                    if ($childId !== null) {
                        $query->orWhere('children.child_id', $childId);
                    }
                });
            }

            if (! empty($filters['ward_id'])) {
                $childrenQuery->whereHas('guardian', fn (Builder $query) => $query
                    ->where('ward_id', $filters['ward_id'])
                    ->orWhereHas('user.userAddresses', fn (Builder $addressQuery) => $addressQuery
                        ->where('ward_id', $filters['ward_id'])
                        ->where('is_active', true)
                        ->whereNull('ended_at')));
            }

            if (! empty($filters['gender_id'])) {
                $childrenQuery->where('sex_value_id', $filters['gender_id']);
            }

            if (! empty($filters['status'])) {
                if ($filters['status'] === 'overdue') {
                    $childrenQuery->whereHas('schedules', $overdueSchedule);
                } elseif ($filters['status'] === 'due') {
                    $childrenQuery->whereHas('schedules', $dueSchedule)
                        ->whereDoesntHave('schedules', $overdueSchedule);
                } else {
                    $childrenQuery->whereDoesntHave('schedules', $overdueSchedule)
                        ->whereDoesntHave('schedules', $dueSchedule);
                }
            }

            $records = $childrenQuery->orderByDesc('created_at')->paginate(10)->withQueryString();
        } else {
            $registrationQuery = ChildRegistration::query()
                ->with(['parent', 'ward', 'sexValue'])
                ->whereIn('ward_id', $wardIds)
                ->whereIn('status', [
                    ChildRegistration::STATUS_PENDING,
                    ChildRegistration::STATUS_CORRECTION_REQUESTED,
                ]);

            if (! empty($filters['search'])) {
                $search = trim($filters['search']);
                $registrationQuery->where(function (Builder $query) use ($search): void {
                    $query->where('child_name', 'like', "%{$search}%")
                        ->orWhere('registration_id', 'like', "%{$search}%")
                        ->orWhereHas('parent', fn (Builder $parentQuery) => $parentQuery
                            ->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            }

            if (! empty($filters['ward_id'])) {
                $registrationQuery->where('ward_id', $filters['ward_id']);
            }

            if (! empty($filters['status'])) {
                $registrationQuery->where('status', $filters['status']);
            }

            if (! empty($filters['submitted_date'])) {
                $registrationQuery->whereDate('created_at', $filters['submitted_date']);
            }

            $records = $registrationQuery->orderByDesc('created_at')->paginate(10)->withQueryString();
        }

        $stats = [
            'total_children' => (clone $assignedChildren)->count(),
            'up_to_date' => (clone $assignedChildren)
                ->whereDoesntHave('schedules', $overdueSchedule)
                ->whereDoesntHave('schedules', $dueSchedule)
                ->count(),
            'due' => (clone $assignedChildren)
                ->whereHas('schedules', $dueSchedule)
                ->whereDoesntHave('schedules', $overdueSchedule)
                ->count(),
            'overdue' => (clone $assignedChildren)->whereHas('schedules', $overdueSchedule)->count(),
            'pending' => ChildRegistration::query()->whereIn('ward_id', $wardIds)
                ->where('status', ChildRegistration::STATUS_PENDING)->count(),
            'submitted_today' => ChildRegistration::query()->whereIn('ward_id', $wardIds)
                ->whereDate('created_at', today())->count(),
            'correction_requested' => ChildRegistration::query()->whereIn('ward_id', $wardIds)
                ->where('status', ChildRegistration::STATUS_CORRECTION_REQUESTED)->count(),
            'verified_this_month' => ChildRegistration::query()->whereIn('ward_id', $wardIds)
                ->where('status', ChildRegistration::STATUS_VERIFIED)
                ->whereBetween('reviewed_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
        ];

        return view('health-workers.children.index', [
            'tab' => $tab,
            'records' => $records,
            'filters' => $filters,
            'villages' => $villages,
            'genderOptions' => $this->genderOptions(),
            'stats' => $stats,
        ]);
    }

    public function showChild(string $roleSlug, Child $child, Request $request): View
    {
        $this->authorizeHealthWorker($request);
        $wardIds = $this->activeWardIds($request);
        abort_unless(
            Child::query()
                ->whereKey($child->getKey())
                ->whereHas('guardian', fn (Builder $query) => $this->assignedGuardianQuery($query, $wardIds))
                ->exists(),
            404
        );

        $child->load([
            'guardian.user.userAddresses' => fn (HasMany $query) => $query
                ->whereIn('ward_id', $wardIds)
                ->where('is_active', true)
                ->whereNull('ended_at')
                ->with('ward'),
            'guardian.ward',
            'sexValue',
            'schedules.vaccine',
            'vaccinationRecords.vaccine',
        ]);

        return view('health-workers.children.child-show', compact('child'));
    }

    public function createWorker(string $roleSlug, Request $request): View
    {
        $this->authorizeHealthWorker($request);
        $villages = Ward::query()
            ->with('township:id,name')
            ->whereIn('id', $this->activeWardIds($request))
            ->orderBy('name')
            ->get(['id', 'township_id', 'name']);

        return view('health-workers.children.create', [
            'villages' => $villages,
            'townships' => Township::query()
                ->whereIn('id', $villages->pluck('township_id'))
                ->orderBy('name')
                ->get(['id', 'name']),
            'genderOptions' => $this->genderOptions(),
            'guardianRelationships' => self::GUARDIAN_RELATIONSHIPS,
        ]);
    }

    public function storeWorker(string $roleSlug, Request $request): RedirectResponse
    {
        $this->authorizeHealthWorker($request);
        $wardIds = $this->activeWardIds($request);
        $validated = $request->validate([
            'child_name' => ['required', 'string', 'max:150'],
            'sex_value_id' => [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id')->where(function ($query): void {
                    $query->where('is_active', true)->whereIn(
                        'master_data_category_id',
                        MasterDataCategory::query()->where('key', 'gender')->select('id')
                    );
                }),
            ],
            'date_of_birth' => ['required', 'date', 'before_or_equal:today', 'after:'.today()->subYears(18)->toDateString()],
            'place_of_birth' => ['nullable', 'string', 'max:200'],
            'household_id' => ['nullable', 'string', 'max:100'],
            'guardian_name' => ['required', 'string', 'max:150'],
            'relationship' => ['required', Rule::in(self::GUARDIAN_RELATIONSHIPS)],
            'guardian_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\\-\\s()]{6,30}$/'],
            'guardian_email' => ['nullable', 'email', 'max:150'],
            'township_id' => ['required', 'integer', 'exists:townships,id'],
            'ward_id' => ['required', 'integer', Rule::in($wardIds->all())],
            'address_detail' => ['nullable', 'string', 'max:255'],
        ]);

        $ward = Ward::query()
            ->whereKey($validated['ward_id'])
            ->where('township_id', $validated['township_id'])
            ->whereIn('id', $wardIds)
            ->first();

        if (! $ward) {
            return back()
                ->withErrors(['ward_id' => 'Select a village assigned to you in the selected township.'])
                ->withInput();
        }

        DB::transaction(function () use ($validated, $ward, $request): void {
            $guardian = Guardian::create([
                'full_name' => $validated['guardian_name'],
                'phone' => $validated['guardian_phone'],
                'email' => $validated['guardian_email'] ?? null,
                'relationship_note' => $validated['relationship'],
                'ward_id' => $ward->getKey(),
                'address_detail' => $validated['address_detail'] ?? null,
            ]);

            Child::create([
                'guardian_id' => $guardian->getKey(),
                'full_name' => $validated['child_name'],
                'date_of_birth' => $validated['date_of_birth'],
                'sex_value_id' => $validated['sex_value_id'],
                'place_of_birth' => $validated['place_of_birth'] ?? null,
                'household_id' => $validated['household_id'] ?? null,
                'registered_by_user_id' => $request->user()->getKey(),
            ]);
        });

        return redirect()->route('role.children.index', ['roleSlug' => $roleSlug, 'tab' => 'children'])
            ->with('success', 'Child registered successfully.');
    }

    public function show(string $roleSlug, ChildRegistration $childRegistration, Request $request): View
    {
        $this->authorizeHealthWorker($request);
        abort_unless($this->activeWardIds($request)->contains($childRegistration->ward_id), 404);
        $childRegistration->load(['parent', 'ward.township', 'sexValue', 'child', 'reviewer']);

        return view('health-workers.children.show', ['registration' => $childRegistration]);
    }

    public function verify(string $roleSlug, ChildRegistration $childRegistration, Request $request): RedirectResponse
    {
        $this->authorizeHealthWorker($request);
        abort_unless($this->activeWardIds($request)->contains($childRegistration->ward_id), 404);

        DB::transaction(function () use ($childRegistration, $request): void {
            $registration = ChildRegistration::query()
                ->lockForUpdate()
                ->findOrFail($childRegistration->getKey());
            abort_unless($registration->status === ChildRegistration::STATUS_PENDING, 409);

            $guardian = Guardian::firstOrCreate(['user_id' => $registration->parent_user_id]);
            $child = Child::create([
                'guardian_id' => $guardian->guardian_id,
                'full_name' => $registration->child_name,
                'date_of_birth' => $registration->date_of_birth,
                'sex_value_id' => $registration->sex_value_id,
                'birth_weight' => $registration->birth_weight,
                'place_of_birth' => $registration->place_of_birth,
            ]);

            UserAddress::firstOrCreate(
                [
                    'user_id' => $registration->parent_user_id,
                    'ward_id' => $registration->ward_id,
                    'is_active' => true,
                    'ended_at' => null,
                ],
                ['assigned_at' => today()->toDateString(), 'is_primary' => false]
            );

            $registration->update([
                'status' => ChildRegistration::STATUS_VERIFIED,
                'correction_note' => null,
                'child_id' => $child->getKey(),
                'reviewed_by_user_id' => $request->user()->getKey(),
                'reviewed_at' => now(),
            ]);
        });

        return redirect()->route('role.children.index', ['tab' => 'children'])
            ->with('success', 'Child registration verified and added to the child list.');
    }

    public function requestCorrection(string $roleSlug, ChildRegistration $childRegistration, Request $request): RedirectResponse
    {
        $this->authorizeHealthWorker($request);
        abort_unless($this->activeWardIds($request)->contains($childRegistration->ward_id), 404);
        $validated = $request->validate([
            'correction_note' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $updated = ChildRegistration::query()
            ->whereKey($childRegistration->getKey())
            ->where('status', ChildRegistration::STATUS_PENDING)
            ->update([
                'status' => ChildRegistration::STATUS_CORRECTION_REQUESTED,
                'correction_note' => $validated['correction_note'],
                'reviewed_by_user_id' => $request->user()->getKey(),
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);
        abort_unless($updated, 409);

        return redirect()->route('role.children.index')
            ->with('success', 'Correction requested. The parent can update and resubmit the registration.');
    }

    public function parentIndex(Request $request): View
    {
        $registrations = ChildRegistration::query()
            ->with(['ward', 'reviewer'])
            ->where('parent_user_id', $request->user()->getKey())
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('child-registrations.index', compact('registrations'));
    }

    public function createParent(): View
    {
        return view('child-registrations.create', $this->parentFormOptions());
    }

    public function storeParent(Request $request): RedirectResponse
    {
        $validated = $this->validateParentRegistration($request);
        ChildRegistration::create([
            ...$validated,
            'parent_user_id' => $request->user()->getKey(),
            'status' => ChildRegistration::STATUS_PENDING,
        ]);

        return redirect()->route('child-registrations.index')
            ->with('success', 'Child registration submitted. A Health Worker will review it.');
    }

    public function editParent(ChildRegistration $childRegistration, Request $request): View
    {
        $this->authorizeParentRegistration($childRegistration, $request);
        abort_unless($childRegistration->status === ChildRegistration::STATUS_CORRECTION_REQUESTED, 404);

        return view('child-registrations.edit', [
            ...$this->parentFormOptions(),
            'registration' => $childRegistration,
        ]);
    }

    public function updateParent(ChildRegistration $childRegistration, Request $request): RedirectResponse
    {
        $this->authorizeParentRegistration($childRegistration, $request);
        abort_unless($childRegistration->status === ChildRegistration::STATUS_CORRECTION_REQUESTED, 404);
        $validated = $this->validateParentRegistration($request);

        $childRegistration->update([
            ...$validated,
            'status' => ChildRegistration::STATUS_PENDING,
            'correction_note' => null,
            'reviewed_by_user_id' => null,
            'reviewed_at' => null,
        ]);

        return redirect()->route('child-registrations.index')
            ->with('success', 'Updated child registration resubmitted for verification.');
    }

    private function validateParentRegistration(Request $request): array
    {
        return $request->validate([
            'child_name' => ['required', 'string', 'max:150'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:today', 'after:'.today()->subYears(18)->toDateString()],
            'ward_id' => ['required', 'integer', 'exists:wards,id'],
            'sex_value_id' => [
                'nullable',
                'integer',
                Rule::exists('master_data_items', 'id')->where(function ($query): void {
                    $query->where('is_active', true)->whereIn(
                        'master_data_category_id',
                        MasterDataCategory::query()->where('key', 'gender')->select('id')
                    );
                }),
            ],
            'birth_weight' => ['nullable', 'numeric', 'between:0.1,15'],
            'place_of_birth' => ['nullable', 'string', 'max:200'],
        ]);
    }

    private function parentFormOptions(): array
    {
        return [
            'villages' => Ward::query()->with('township')->orderBy('name')->get(),
            'sexOptions' => $this->genderOptions(),
        ];
    }

    private function genderOptions(): EloquentCollection
    {
        return MasterDataItem::query()
            ->where('is_active', true)
            ->whereIn('master_data_category_id', MasterDataCategory::query()->where('key', 'gender')->select('id'))
            ->orderBy('sort_order')
            ->get(['id', 'label']);
    }

    private function assignedChildrenQuery(Collection $wardIds): Builder
    {
        return Child::query()->whereHas('guardian', fn (Builder $query) => $this->assignedGuardianQuery($query, $wardIds));
    }

    private function assignedGuardianQuery(Builder $query, Collection $wardIds): Builder
    {
        return $query->whereIn('ward_id', $wardIds)
            ->orWhereHas('user.userAddresses', fn (Builder $addressQuery) => $addressQuery
                ->whereIn('ward_id', $wardIds)
                ->where('is_active', true)
                ->whereNull('ended_at'));
    }

    private function authorizeParentRegistration(ChildRegistration $childRegistration, Request $request): void
    {
        abort_unless($childRegistration->parent_user_id === $request->user()->getKey(), 404);
    }

    private function authorizeHealthWorker(Request $request): void
    {
        abort_unless(
            $request->attributes->get('activeRole')
                && Str::slug($request->attributes->get('activeRole')->name) === 'health-worker',
            403
        );
    }

    private function activeWardIds(Request $request): Collection
    {
        return HealthWorkerAssignment::query()
            ->where('health_worker_id', $request->user()->getKey())
            ->where('is_active', true)
            ->whereNull('ended_at')
            ->pluck('ward_id');
    }

    private function assignedWards(Collection $wardIds): EloquentCollection
    {
        return Ward::query()->whereIn('id', $wardIds)->orderBy('name')->get(['id', 'name']);
    }
}
