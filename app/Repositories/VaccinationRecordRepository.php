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
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
            ->paginate(10)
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

            $batch = VaccineStockBatch::query()
                ->join('vaccine_stock', 'vaccine_stock_batches.batch_id', '=', 'vaccine_stock.batch_id')
                ->where('vaccine_stock_batches.vaccine_id', $vaccineId)
                ->whereDate('vaccine_stock_batches.expiry_date', '>=', today())
                ->where('vaccine_stock.quantity_on_hand', '>', 0)
                ->orderBy('vaccine_stock_batches.expiry_date')
                ->orderBy('vaccine_stock_batches.batch_id')
                ->lockForUpdate()
                ->first(['vaccine_stock_batches.*']);

            if (! $batch) {
                throw ValidationException::withMessages([
                    'vaccine_id' => 'This vaccine has no available stock.',
                ]);
            }

            $stock = VaccineStock::query()
                ->where('batch_id', $batch->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $stock->quantity_on_hand = (int) $stock->quantity_on_hand - 1;
            $stock->save();

            $scheduleId = $this->completeMatchingSchedule(
                $childId,
                $vaccineId,
                $doseNumber
            );

            $data['batch_id'] = $batch->getKey();
            $data['schedule_id'] = $scheduleId;
            $data['administered_by_user_id'] = $userId;
            $data['created_at'] = now();

            return VaccinationRecord::create($data);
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
