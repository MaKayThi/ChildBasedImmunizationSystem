<?php

namespace App\Repositories;

use App\Contracts\ChildManagementInterface;
use App\Models\Child;
use App\Models\ChildRegistration;
use App\Models\VaccinationRecord;
use App\Models\Guardian;
use App\Models\HealthWorkerAssignment;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Township;
use App\Models\UserAddress;
use App\Models\Vaccine;
use App\Models\Ward;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class ChildManagementRepository extends BaseRepository implements ChildManagementInterface
{
    public function __construct()
    {
        parent::__construct('Child');
    }

    public function activeWardIds(int $userId): Collection
    {
        return HealthWorkerAssignment::query()
            ->where('health_worker_id', $userId)
            ->where('is_active', true)
            ->whereNull('ended_at')
            ->pluck('ward_id');
    }

    public function assignedWards(Collection $wardIds): EloquentCollection
    {
        return Ward::query()->whereIn('id', $wardIds)->orderBy('name')->get(['id', 'name']);
    }

    public function genderOptions(): EloquentCollection
    {
        return MasterDataItem::query()
            ->where('is_active', true)
            ->whereIn('master_data_category_id', MasterDataCategory::query()->where('key', 'gender')->select('id'))
            ->orderBy('sort_order')
            ->get(['id', 'label']);
    }

    public function isActiveGenderOption(int $genderId): bool
    {
        return MasterDataItem::query()
            ->whereKey($genderId)
            ->where('is_active', true)
            ->whereIn('master_data_category_id', MasterDataCategory::query()->where('key', 'gender')->select('id'))
            ->exists();
    }

    public function assignedChildrenQuery(Collection $wardIds): Builder
    {
        return Child::query()->whereHas('guardian', fn (Builder $query) => $this->assignedGuardianQuery($query, $wardIds));
    }

    public function assignedGuardianQuery(Builder $query, Collection $wardIds): Builder
    {
        return $query
            ->whereIn('ward_id', $wardIds)
            ->orWhereHas('user.userAddresses', fn (Builder $addressQuery) => $addressQuery
                ->whereIn('ward_id', $wardIds)
                ->where('is_active', true)
                ->whereNull('ended_at'));
    }

    public function childIsAssigned(int $childId, Collection $wardIds): bool
    {
        return $this->assignedChildrenQuery($wardIds)->whereKey($childId)->exists();
    }

    public function findAssignedChild(int $childId, Collection $wardIds): Child
    {
        return $this->assignedChildrenQuery($wardIds)
            ->whereKey($childId)
            ->with($this->getEagerLoads())
            ->with([
                'guardian.user.userAddresses' => fn (HasMany $addressQuery) => $addressQuery
                    ->whereIn('ward_id', $wardIds)
                    ->where('is_active', true)
                    ->whereNull('ended_at')
                    ->with('ward.township.district.state.country'),
                'guardian.user.addresses' => fn ($addressQuery) => $addressQuery
                    ->with(['ward.township.district.state.country'])
                    ->latest(),
                'guardian.ward',
                'schedules.vaccine',
                'schedules.guideline',
                'schedules.latestRecord.administeredBy',
                'schedules.latestRecord.verifiedBy',
                'vaccinationRecords.vaccine',
                'vaccinationRecords.vaccine.guidelines',
                'vaccinationRecords.administeredBy',
                'vaccinationRecords.verifiedBy:id,first_name,middle_name,last_name',
            ])
            ->firstOrFail();
    }

    public function childrenForIndex(array $filters, Collection $wardIds): LengthAwarePaginator
    {
        $today = today()->toDateString();
        $dueThrough = today()->addDays(30)->toDateString();
        $overdueSchedule = static fn (Builder $query): Builder => $query
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $today)
            ->whereDoesntHave('status', fn (Builder $statusQuery) => $statusQuery->where('key', 'skipped'));
        $dueSchedule = static fn (Builder $query): Builder => $query
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>', $today)
            ->whereDate('due_date', '<=', $dueThrough);
        $manualReviewSchedule = static fn (Builder $query): Builder => $query
            ->whereNull('completed_at')->where('requires_manual_review', true);

        $query = $this->assignedChildrenQuery($wardIds)
            ->with($this->getEagerLoads())
            ->with([
                'guardian.user.userAddresses' => fn (HasMany $addressQuery) => $addressQuery
                    ->whereIn('ward_id', $wardIds)->where('is_active', true)->whereNull('ended_at')->with('ward'),
                'guardian.ward',
            ])
            ->withCount([
                'schedules as overdue_schedule_count' => $overdueSchedule,
                'schedules as due_schedule_count' => $dueSchedule,
                'schedules as manual_review_schedule_count' => $manualReviewSchedule,
            ]);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $childId = preg_match('/^(?:CH-)?0*(\d+)$/i', $search, $matches) ? (int) $matches[1] : null;
            $query->where(function (Builder $childQuery) use ($search, $childId): void {
                $childQuery->where('full_name', 'like', "%{$search}%");
                if ($childId !== null) {
                    $childQuery->orWhere('children.child_id', $childId);
                }
            });
        }
        if (! empty($filters['ward_id'])) {
            $query->whereHas('guardian', fn (Builder $guardianQuery) => $guardianQuery
                ->where('ward_id', $filters['ward_id'])
                ->orWhereHas('user.userAddresses', fn (Builder $addressQuery) => $addressQuery
                    ->where('ward_id', $filters['ward_id'])->where('is_active', true)->whereNull('ended_at')));
        }
        if (! empty($filters['gender_id'])) {
            $query->where('sex_value_id', $filters['gender_id']);
        }
        if (! empty($filters['status'])) {
            if ($filters['status'] === 'overdue') {
                $query->whereHas('schedules', $overdueSchedule);
            } elseif ($filters['status'] === 'due') {
                $query->whereHas('schedules', $dueSchedule)->whereDoesntHave('schedules', $overdueSchedule);
            } elseif ($filters['status'] === 'manual_review') {
                $query->whereHas('schedules', $manualReviewSchedule);
            } else {
                $query->whereDoesntHave('schedules', $overdueSchedule)
                    ->whereDoesntHave('schedules', $dueSchedule)
                    ->whereDoesntHave('schedules', $manualReviewSchedule);
            }
        }

        return $query->orderByDesc('created_at')->paginate(10)->withQueryString();
    }

    public function registrationsForIndex(array $filters, Collection $wardIds): LengthAwarePaginator
    {
        $query = ChildRegistration::query()
            ->with($this->registrationEagerLoads())
            ->whereIn('ward_id', $wardIds)
            ->whereIn('status', [ChildRegistration::STATUS_PENDING, ChildRegistration::STATUS_CORRECTION_REQUESTED]);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $registrationQuery) use ($search): void {
                $registrationQuery->where('child_name', 'like', "%{$search}%")
                    ->orWhere('registration_id', 'like', "%{$search}%")
                    ->orWhereHas('parent', fn (Builder $parentQuery) => $parentQuery
                        ->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }
        if (! empty($filters['ward_id'])) {
            $query->where('ward_id', $filters['ward_id']);
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['submitted_date'])) {
            $query->whereDate('created_at', $filters['submitted_date']);
        }

        return $query->orderByDesc('created_at')->paginate(10)->withQueryString();
    }

    public function childStats(Collection $wardIds): array
    {
        $today = today()->toDateString();
        $dueThrough = today()->addDays(30)->toDateString();
        $overdueSchedule = static fn (Builder $query): Builder => $query
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $today)
            ->whereDoesntHave('status', fn (Builder $statusQuery) => $statusQuery->where('key', 'skipped'));
        $dueSchedule = static fn (Builder $query): Builder => $query
            ->whereNull('completed_at')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>', $today)
            ->whereDate('due_date', '<=', $dueThrough);
        $manualReviewSchedule = static fn (Builder $query): Builder => $query
            ->whereNull('completed_at')->where('requires_manual_review', true);
        $assignedChildren = $this->assignedChildrenQuery($wardIds);

        return [
            'total_children' => (clone $assignedChildren)->count(),
            'up_to_date' => (clone $assignedChildren)->whereDoesntHave('schedules', $overdueSchedule)->whereDoesntHave('schedules', $dueSchedule)->whereDoesntHave('schedules', $manualReviewSchedule)->count(),
            'due' => (clone $assignedChildren)->whereHas('schedules', $dueSchedule)->whereDoesntHave('schedules', $overdueSchedule)->count(),
            'overdue' => (clone $assignedChildren)->whereHas('schedules', $overdueSchedule)->count(),
            'manual_review' => (clone $assignedChildren)->whereHas('schedules', $manualReviewSchedule)->count(),
            'pending' => ChildRegistration::query()->whereIn('ward_id', $wardIds)->where('status', ChildRegistration::STATUS_PENDING)->count(),
            'submitted_today' => ChildRegistration::query()->whereIn('ward_id', $wardIds)->whereDate('created_at', today())->count(),
            'correction_requested' => ChildRegistration::query()->whereIn('ward_id', $wardIds)->where('status', ChildRegistration::STATUS_CORRECTION_REQUESTED)->count(),
            'verified_this_month' => ChildRegistration::query()->whereIn('ward_id', $wardIds)->where('status', ChildRegistration::STATUS_VERIFIED)->whereBetween('reviewed_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
        ];
    }

    public function workerWards(Collection $wardIds): EloquentCollection
    {
        return Ward::query()->with(config('eager.models.' . Ward::class . '.eager_load', []))
            ->whereIn('id', $wardIds)->orderBy('name')->get(['id', 'township_id', 'name']);
    }

    public function workerVaccines(): EloquentCollection
    {
        return Vaccine::query()->orderBy('vaccine_name')->get(['vaccine_id', 'vaccine_name']);
    }

    public function townshipsForWards(Collection $wardIds): EloquentCollection
    {
        $townshipIds = Ward::query()->whereIn('id', $wardIds)->select('township_id');

        return Township::query()->whereIn('id', $townshipIds)->orderBy('name')->get(['id', 'name']);
    }

    public function findAssignedWard(int $wardId, int $townshipId, Collection $wardIds): ?Ward
    {
        return Ward::query()->whereKey($wardId)->where('township_id', $townshipId)->whereIn('id', $wardIds)->first();
    }

    public function createHealthWorkerChild(array $data, int $userId, int $wardId): Child
    {
        $guardian = Guardian::create([
            'full_name' => $data['guardian_name'],
            'phone' => $data['guardian_phone'],
            'email' => $data['guardian_email'] ?? null,
            'relationship_note' => $data['relationship'],
            'ward_id' => $wardId,
            'address_detail' => $data['address_detail'] ?? null,
        ]);

        $child = Child::create([
            'guardian_id' => $guardian->getKey(),
            'full_name' => $data['child_name'],
            'date_of_birth' => $data['date_of_birth'],
            'sex_value_id' => $data['sex_value_id'],
            'birth_weight' => $data['birth_weight'] ?? null,
            'place_of_birth' => $data['place_of_birth'] ?? null,
            'household_id' => $data['household_id'] ?? null,
            'village_name' => $data['village_name'],
            'registered_by_user_id' => $userId,
        ]);

        foreach ($data['prior_vaccinations'] ?? [] as $vaccination) {
            VaccinationRecord::create([
                'child_id' => $child->getKey(),
                'vaccine_id' => $vaccination['vaccine_id'],
                'dose_number' => $vaccination['dose_number'],
                'administered_at' => Carbon::parse($vaccination['administered_at'])->startOfDay(),
                'administered_by_user_id' => null,
                'record_source' => VaccinationRecord::SOURCE_HEALTH_WORKER_REPORTED,
                'notes' => 'Historical dose recorded by a health worker during child registration.',
                'created_at' => now(),
            ]);
        }

        return $child;
    }

    public function findAssignedRegistration(int $registrationId, Collection $wardIds): ChildRegistration
    {
        return ChildRegistration::query()
            ->with([...$this->registrationEagerLoads(), 'ward.township', 'child'])
            ->whereKey($registrationId)->whereIn('ward_id', $wardIds)->firstOrFail();
    }

    public function verifyRegistration(int $registrationId, int $reviewerId, array $verifiedDoseDates): Child
    {
        $registration = ChildRegistration::query()->lockForUpdate()->findOrFail($registrationId);
        abort_unless($registration->status === ChildRegistration::STATUS_PENDING, 409);
        $priorVaccinations = $registration->priorVaccinations()->lockForUpdate()->get();

        $guardian = Guardian::firstOrCreate(['user_id' => $registration->parent_user_id]);

        $child = Child::create([
            'guardian_id' => $guardian->guardian_id,
            'full_name' => $registration->child_name,
            'date_of_birth' => $registration->date_of_birth,
            'sex_value_id' => $registration->sex_value_id,
            'birth_weight' => $registration->birth_weight,
            'place_of_birth' => $registration->place_of_birth,
            'birth_registration_number' => $registration->birth_registration_number,
        ]);

        UserAddress::firstOrCreate(
            ['user_id' => $registration->parent_user_id, 'ward_id' => $registration->ward_id, 'is_active' => true, 'ended_at' => null],
            ['assigned_at' => today()->toDateString(), 'is_primary' => false]
        );

        foreach ($priorVaccinations as $priorVaccination) {
            $vaccinationId = (int) $priorVaccination->getKey();
            $administeredAt = $verifiedDoseDates[$vaccinationId] ?? null;

            if (! $administeredAt) {
                throw ValidationException::withMessages([
                    'verified_dose_dates.'.$vaccinationId => 'Confirm the administration date for every reported dose before verifying this registration.',
                ]);
            }

            $verifiedDate = Carbon::parse($administeredAt)->startOfDay();
            if (
                $verifiedDate->lt($registration->date_of_birth)
                || $verifiedDate->gt(today())
            ) {
                throw ValidationException::withMessages([
                    'verified_dose_dates.'.$vaccinationId => 'The verified administration date must be between the child’s birth date and today.',
                ]);
            }

            $priorVaccination->update([
                'verified_administered_at' => $verifiedDate->toDateString(),
                'verified_by_user_id' => $reviewerId,
            ]);

            VaccinationRecord::create([
                'child_id' => $child->getKey(),
                'vaccine_id' => $priorVaccination->vaccine_id,
                'dose_number' => $priorVaccination->dose_number,
                'administered_at' => $verifiedDate,
                'administered_by_user_id' => null,
                'verified_by_user_id' => $reviewerId,
                'record_source' => VaccinationRecord::SOURCE_PARENT_REPORTED_VERIFIED,
                'notes' => 'Historical dose reported by parent and verified during child registration review.',
                'created_at' => now(),
            ]);
        }

        $registration->update([
            'status' => ChildRegistration::STATUS_VERIFIED,
            'correction_note' => null,
            'child_id' => $child->getKey(),
            'reviewed_by_user_id' => $reviewerId,
            'reviewed_at' => now(),
        ]);

        return $child;
    }

    public function requestCorrection(int $registrationId, string $correctionNote, int $reviewerId): void
    {
        $updated = ChildRegistration::query()
            ->whereKey($registrationId)->where('status', ChildRegistration::STATUS_PENDING)
            ->update([
                'status' => ChildRegistration::STATUS_CORRECTION_REQUESTED,
                'correction_note' => $correctionNote,
                'reviewed_by_user_id' => $reviewerId,
                'reviewed_at' => now(),
                'updated_at' => now(),
            ]);

        abort_unless($updated, 409);
    }

    private function registrationEagerLoads(): array
    {
        return array_values(array_unique([
            ...config('eager.models.' . ChildRegistration::class . '.eager_load', []),
            'reportedVaccine:vaccine_id,vaccine_name',
            'priorVaccinations.vaccine:vaccine_id,vaccine_name',
            'priorVaccinations.verifier:id,first_name,middle_name,last_name',
        ]));
    }

    public function parentRegistrations(int $userId): LengthAwarePaginator
    {
        return ChildRegistration::query()
            ->with($this->registrationEagerLoads())
            ->where('parent_user_id', $userId)
            ->orderByDesc('created_at')->paginate(10)->withQueryString();
    }

    public function parentFormOptions(): array
    {
        return [
            'sexOptions' => $this->genderOptions(),
            'vaccines' => Vaccine::query()->orderBy('vaccine_name')->get(['vaccine_id', 'vaccine_name']),
        ];
    }

    public function createParentRegistration(array $data, int $parentUserId, array $priorVaccinations): ChildRegistration
    {
        return DB::transaction(function () use ($data, $parentUserId, $priorVaccinations): ChildRegistration {
            $registration = ChildRegistration::create([
                ...$data,
                'parent_user_id' => $parentUserId,
                'status' => ChildRegistration::STATUS_PENDING,
            ]);

            $this->createParentVaccinations($registration, $priorVaccinations);

            return $registration;
        });
    }

    public function resubmitParentRegistration(int $registrationId, array $data, array $priorVaccinations): bool
    {
        return DB::transaction(function () use ($registrationId, $data, $priorVaccinations): bool {
            $updated = ChildRegistration::query()
                ->whereKey($registrationId)->where('status', ChildRegistration::STATUS_CORRECTION_REQUESTED)
                ->update([
                    ...$data,
                    'status' => ChildRegistration::STATUS_PENDING,
                    'correction_note' => null,
                    'reviewed_by_user_id' => null,
                    'reviewed_at' => null,
                    'updated_at' => now(),
                ]);

            if ($updated === 0) {
                return false;
            }

            $registration = ChildRegistration::query()->findOrFail($registrationId);
            $registration->priorVaccinations()->delete();
            $this->createParentVaccinations($registration, $priorVaccinations);

            return true;
        });
    }

    private function createParentVaccinations(ChildRegistration $registration, array $priorVaccinations): void
    {
        $registration->priorVaccinations()->createMany(array_map(
            static fn (array $vaccination): array => [
                'vaccine_id' => $vaccination['vaccine_id'],
                'dose_number' => $vaccination['dose_number'],
                'reported_administered_at' => $vaccination['administered_at'] ?? null,
            ],
            $priorVaccinations
        ));
    }
}
