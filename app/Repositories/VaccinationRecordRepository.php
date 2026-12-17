<?php

namespace App\Repositories;

use App\Contracts\VaccinationRecordInterface;
use App\Models\VaccinationRecord;
use App\Models\VaccinationSchedule;
use App\Models\MasterDataItem;
use App\Models\User;
use App\Models\Child;
use App\Models\Vaccine;
use App\Models\VaccineStock;
use App\Models\VaccineStockBatch;
use App\Models\Ward;
use App\Models\VaccinationSession;
use App\Models\VaccineStockTransaction;
use App\Models\VillageVaccineStock;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class VaccinationRecordRepository extends BaseRepository implements VaccinationRecordInterface
{
    public function __construct()
    {
        parent::__construct('VaccinationRecord');
    }

    public function activeWardIds(int $userId): Collection
    {
        return User::findOrFail($userId)
            ->activeHealthWorkerAssignments()
            ->pluck('ward_id')
            ->unique()
            ->values();
    }

    public function getAssignedVillages(Collection $wardIds): Collection
    {
        return Ward::query()
            ->whereIn('id', $wardIds)
            ->orderBy('name')
            ->get();
    }

    public function childIsAssigned(int $childId, Collection $wardIds): bool
    {
        return $this->assignedChildrenQuery($wardIds)
            ->whereKey($childId)
            ->exists();
    }

    public function assignedVillageIdForChild(int $childId, Collection $wardIds): ?int
    {
        $child = Child::query()
            ->whereKey($childId)
            ->with('guardian')
            ->first();

        if (! $child?->guardian) {
            return null;
        }

        $guardianWardId = $child->guardian->ward_id;
        if ($guardianWardId !== null && $wardIds->contains((int) $guardianWardId)) {
            return (int) $guardianWardId;
        }

        if ($guardianWardId !== null) {
            return null;
        }

        $addressWardId = DB::table('user_addresses')
            ->where('user_id', $child->guardian->user_id)
            ->whereIn('ward_id', $wardIds)
            ->where('is_active', true)
            ->whereNull('ended_at')
            ->orderByDesc('is_primary')
            ->orderByDesc('assigned_at')
            ->value('ward_id');

        return $addressWardId === null ? null : (int) $addressWardId;
    }

    public function assignedSessionVillageId(int $sessionId, Collection $wardIds): ?int
    {
        $villageId = VaccinationSession::query()
            ->whereKey($sessionId)
            ->whereIn('village_id', $wardIds)
            ->value('village_id');

        return $villageId === null ? null : (int) $villageId;
    }

    private function assignedChildrenQuery(Collection $wardIds): Builder
    {
        return Child::query()
            ->whereHas('guardian', function (Builder $query) use ($wardIds) {
                $query->where(function (Builder $locationQuery) use ($wardIds) {
                    $locationQuery
                        ->whereIn('ward_id', $wardIds)
                        ->orWhere(function (Builder $fallbackQuery) use ($wardIds) {
                            $fallbackQuery
                                ->whereNull('ward_id')
                                ->whereHas('user.userAddresses', function (Builder $addressQuery) use ($wardIds) {
                                    $addressQuery
                                        ->whereIn('ward_id', $wardIds)
                                        ->where('is_active', true)
                                        ->whereNull('ended_at');
                                });
                        });
                });
            });
    }

    private function getAssignedChildren(Collection $wardIds): Collection
    {
        return $this->assignedChildrenQuery($wardIds)
            ->with([
                'guardian.ward',
                'guardian.user.userAddresses' => function (HasMany $query) use ($wardIds) {
                    $query->whereIn('ward_id', $wardIds)
                        ->where('is_active', true)
                        ->whereNull('ended_at')
                        ->with('ward');
                },
            ])
            ->orderBy('full_name')
            ->get();
    }

    public function getCreateFormData(Collection $wardIds): array
    {
        $children = $this->getAssignedChildren($wardIds);

        $vaccines = Vaccine::query()
            ->where('is_active', true)
            ->orderBy('vaccine_name')
            ->get();

        $sessions = VaccinationSession::query()
            ->whereIn('village_id', $wardIds)
            ->whereDate('session_date', '<=', today())
            ->with('village')
            ->orderByDesc('session_date')
            ->limit(100)
            ->get();

        return [
            'children' => $children,
            'vaccines' => $vaccines,
            'sessions' => $sessions,
        ];
    }

    public function getRecords(
        Collection $wardIds,
        array $filters = []
    ): LengthAwarePaginator {
        return $this->recordsQuery($wardIds, $filters)
            ->with([
                'child.guardian.ward',
                'child.guardian.user.userAddresses' => function (HasMany $query) {
                    $query->where('is_active', true)
                        ->whereNull('ended_at')
                        ->with('ward');
                },
                'vaccine',
                'administeredBy',
            ])
            ->orderByDesc('administered_at')
            ->paginate((int) ($filters['per_page'] ?? 10))
            ->withQueryString();
    }

    public function getRecordStats(Collection $wardIds): array
    {
        $query = $this->recordsQuery($wardIds);

        return [
            'total' => (clone $query)->count(),

            'today' => (clone $query)
                ->whereDate('administered_at', today())
                ->count(),

            'this_month' => (clone $query)
                ->whereMonth('administered_at', now()->month)
                ->whereYear('administered_at', now()->year)
                ->count(),

            'villages' => $wardIds->unique()->count(),
        ];
    }

    public function getExportRecords(
        Collection $wardIds,
        array $filters = []
    ): Collection {
        return $this->recordsQuery($wardIds, $filters)
            ->with([
                'child.guardian.ward',
                'child.guardian.user.userAddresses' => function (HasMany $query) {
                    $query->where('is_active', true)
                        ->whereNull('ended_at')
                        ->with('ward');
                },
                'vaccine',
                'administeredBy',
            ])
            ->orderByDesc('administered_at')
            ->get();
    }

    public function vaccinationRecordExists(
        int $childId,
        int $vaccineId,
        int $doseNumber
    ): bool {
        return VaccinationRecord::query()
            ->where('child_id', $childId)
            ->where('vaccine_id', $vaccineId)
            ->where('dose_number', $doseNumber)
            ->exists();
    }

    public function createVaccinationRecord(array $data): VaccinationRecord
    {
        return VaccinationRecord::create($data);
    }

    public function vaccineHasAvailableStock(int $vaccineId): bool
    {
        return VaccineStockBatch::query()
            ->join('vaccine_stock', 'vaccine_stock_batches.batch_id', '=', 'vaccine_stock.batch_id')
            ->where('vaccine_stock_batches.vaccine_id', $vaccineId)
            ->whereDate('vaccine_stock_batches.expiry_date', '>=', today())
            ->where('vaccine_stock.quantity_on_hand', '>', 0)
            ->exists();
    }

    public function storeVaccinationRecord(array $data, int $userId): VaccinationRecord
    {
        return DB::transaction(function () use ($data, $userId): VaccinationRecord {
            $childId = (int) $data['child_id'];
            $vaccineId = (int) $data['vaccine_id'];
            $doseNumber = (int) $data['dose_number'];

            if ($this->vaccinationRecordExists($childId, $vaccineId, $doseNumber)) {
                throw ValidationException::withMessages([
                    'dose_number' => 'This vaccination dose has already been recorded.',
                ]);
            }

            $session = ! empty($data['session_id'])
                ? VaccinationSession::query()
                    ->lockForUpdate()
                    ->findOrFail((int) $data['session_id'])
                : null;
            $villageStock = null;
            $centralStock = null;
            $villageId = isset($data['village_id'])
                ? (int) $data['village_id']
                : null;

            if ($session && $villageId !== (int) $session->village_id) {
                throw ValidationException::withMessages([
                    'session_id' => 'The vaccination session does not match the child’s assigned village.',
                ]);
            }

            if ($villageId !== null) {
                $villageStock = VillageVaccineStock::query()
                    ->join(
                        'vaccine_stock_batches',
                        'village_vaccine_stock.batch_id',
                        '=',
                        'vaccine_stock_batches.batch_id'
                    )
                    ->where('village_vaccine_stock.village_id', $villageId)
                    ->where('vaccine_stock_batches.vaccine_id', $vaccineId)
                    ->whereDate('vaccine_stock_batches.expiry_date', '>=', today())
                    ->where('village_vaccine_stock.quantity_on_hand', '>', 0)
                    ->orderBy('vaccine_stock_batches.expiry_date')
                    ->orderBy('village_vaccine_stock.batch_id')
                    ->lockForUpdate()
                    ->first(['village_vaccine_stock.*']);

                if (! $villageStock) {
                    throw ValidationException::withMessages([
                        'vaccine_id' => 'Insufficient available village stock for this vaccine.',
                    ]);
                }

                $batch = VaccineStockBatch::query()
                    ->whereKey($villageStock->batch_id)
                    ->firstOrFail();
            } else {
                $batch = VaccineStockBatch::query()
                    ->join('vaccine_stock', 'vaccine_stock_batches.batch_id', '=', 'vaccine_stock.batch_id')
                    ->where('vaccine_stock_batches.vaccine_id', $vaccineId)
                    ->whereDate('vaccine_stock_batches.expiry_date', '>=', today())
                    ->where('vaccine_stock.quantity_on_hand', '>', 0)
                    ->orderBy('vaccine_stock_batches.expiry_date')
                    ->orderBy('vaccine_stock_batches.batch_id')
                    ->lockForUpdate()
                    ->first(['vaccine_stock_batches.*']);

                if ($batch) {
                    $centralStock = VaccineStock::query()
                        ->where('batch_id', $batch->batch_id)
                        ->lockForUpdate()
                        ->firstOrFail();
                }
            }

            if (! $batch) {
                throw ValidationException::withMessages([
                    'vaccine_id' => 'This vaccine has no available stock.',
                ]);
            }

            $scheduleId = $this->completeMatchingSchedule(
                $childId,
                $vaccineId,
                $doseNumber
            );

            $data['batch_id'] = $batch->getKey();
            $data['schedule_id'] = $scheduleId;
            $data['administered_by_user_id'] = $userId;
            $data['created_at'] = now();

            $record = VaccinationRecord::create($data);

            if ($villageStock) {
                if ((int) $villageStock->quantity_on_hand < 1) {
                    throw ValidationException::withMessages([
                        'vaccine_id' => 'Insufficient available village stock for this vaccine.',
                    ]);
                }

                $villageStock->quantity_on_hand--;
                $villageStock->updated_at = now();
                $villageStock->save();

                $administrationTypeId = MasterDataItem::query()
                    ->where('key', 'administration')
                    ->whereHas('category', fn (Builder $query) => $query
                        ->where('key', 'stock-transaction-type'))
                    ->value('id');

                if (! $administrationTypeId) {
                    throw new RuntimeException(
                        'The village stock administration transaction type is not configured.'
                    );
                }

                VaccineStockTransaction::query()->create([
                    'batch_id' => $batch->batch_id,
                    'village_id' => $villageId,
                    'transaction_type_value_id' => $administrationTypeId,
                    'quantity_change' => -1,
                    'reference_type' => 'vaccination_record',
                    'reference_id' => $record->record_id,
                    'performed_by_user_id' => $userId,
                    'transaction_date' => $record->administered_at,
                    'notes' => 'Administered to child CH-'
                        .str_pad((string) $childId, 5, '0', STR_PAD_LEFT),
                ]);
            } else {
                $centralStock->quantity_on_hand = (int) $centralStock->quantity_on_hand - 1;
                $centralStock->updated_at = now();
                $centralStock->save();
            }

            return $record;
        });
    }

    public function completeMatchingSchedule(
    int $childId,
    int $vaccineId,
    int $doseNumber
): ?int {
    $schedule = VaccinationSchedule::query()
        ->where('child_id', $childId)
        ->where('vaccine_id', $vaccineId)
        ->where('dose_number', $doseNumber)
        ->lockForUpdate()
        ->first();

    if (! $schedule) {
        return null;
    }

    $completedStatus = MasterDataItem::query()
        ->where('key', 'completed')
        ->whereHas('category', function (Builder $query) {
            $query->where('key', 'status');
        })
        ->first();

    if ($completedStatus) {
        $schedule->status_value_id = $completedStatus->getKey();
    }
    $schedule->completed_at = now();
    $schedule->save();

    return (int) $schedule->getKey();
}

    private function recordsQuery(
        Collection $wardIds,
        array $filters = []
    ): Builder {
        // Restrict a selected village to the Health Worker's assignments.
        if (! empty($filters['ward_id'])) {
            $wardIds = $wardIds
                ->intersect([(int) $filters['ward_id']])
                ->values();
        }

        $childKey = (new Child())->getQualifiedKeyName();

        $query = VaccinationRecord::query()
            ->whereNotNull('administered_by_user_id')
            ->whereIn(
                'child_id',
                $this->assignedChildrenQuery($wardIds)->select($childKey)
            );

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->whereHas('child', function (Builder $childQuery) use ($search) {
                $childQuery->where(function (Builder $searchQuery) use ($search) {
                    $searchQuery->where('full_name', 'like', "%{$search}%");

                    if (is_numeric($search)) {
                        $searchQuery->orWhere('child_id', (int) $search);
                    }
                });
            });
        }

        if (! empty($filters['vaccine_id'])) {
            $query->where('vaccine_id', $filters['vaccine_id']);
        }

        if (! empty($filters['status'])) {
            if ($filters['status'] === 'verified') {
                $query->whereNotNull('verified_by_user_id');
            } elseif ($filters['status'] === 'recorded') {
                $query->whereNull('verified_by_user_id');
            }
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('administered_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('administered_at', '<=', $filters['date_to']);
        }

        return $query;
    }
}
