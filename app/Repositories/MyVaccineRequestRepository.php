<?php

namespace App\Repositories;

use App\Contracts\MyVaccineRequestInterface;
use App\Models\ActivityLog;
use App\Models\HealthWorkerAssignment;
use App\Models\MasterDataItem;
use App\Models\Vaccine;
use App\Models\VaccineRequest;
use App\Models\VaccineRequestItem;
use App\Models\VaccineStockBatch;
use App\Models\VaccineStockTransaction;
use App\Models\VillageVaccineStock;
use App\Models\Ward;
use App\Models\VaccinationSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MyVaccineRequestRepository extends BaseRepository implements MyVaccineRequestInterface
{
    public function __construct()
    {
        parent::__construct('VaccineRequest');
    }

    public function indexData(int $userId, array $filters): array
    {
        $statusCounts = DB::table('vaccine_requests')
            ->leftJoin(
                'master_data_items',
                'vaccine_requests.status_value_id',
                '=',
                'master_data_items.id'
            )
            ->where('vaccine_requests.requested_by_user_id', $userId)
            ->select('master_data_items.key')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('master_data_items.key')
            ->get()
            ->mapWithKeys(fn (object $row) => [
                strtolower($row->key ?? 'unassigned') => (int) $row->total,
            ]);

        $villageIds = $this->activeWardIds($userId)
            ->merge(
                VaccineRequest::query()
                    ->where('requested_by_user_id', $userId)
                    ->pluck('village_id')
            )
            ->unique()
            ->values();

        return [
            'requests' => $this->filteredRequests($userId, $filters)
                ->orderByDesc('request_id')
                ->paginate(6)
                ->withQueryString(),
            'villages' => Ward::query()
                ->whereIn('id', $villageIds)
                ->orderBy('name')
                ->get(['id', 'name']),
            'stats' => [
                'total' => VaccineRequest::query()
                    ->where('requested_by_user_id', $userId)
                    ->count(),
                'pending' => $statusCounts->get('pending', 0),
                'processing' => $statusCounts->get('approved', 0)
                    + $statusCounts->get('shipped', 0),
                'received' => $statusCounts->get('received', 0),
                'rejected' => $statusCounts->get('rejected', 0),
            ],
        ];
    }

    public function createData(int $userId): array
    {
        return [
            'sessions' => $this->requestableSessions($userId),
        ];
    }

    public function requestableSessions(int $userId): Collection
    {
        return $this->requestableSessionsQuery($userId)
            ->with([
                'village:id,name',
                'status:id,key,value,label',
                'vaccines.vaccine:vaccine_id,vaccine_name',
            ])
            ->withCount('children')
            ->orderBy('session_date')
            ->orderBy('session_id')
            ->get();
    }

    public function findRequestableSession(
        int $sessionId,
        int $userId,
        bool $lockForUpdate = false
    ): ?VaccinationSession {
        $query = $this->requestableSessionsQuery($userId)
            ->with([
                'village:id,name',
                'status:id,key,value,label',
                'vaccines.vaccine:vaccine_id,vaccine_name',
            ])
            ->withCount('children');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->where('session_id', $sessionId)->first();
    }

    public function availableStockByVaccine(int $villageId, array $vaccineIds): array
    {
        if ($vaccineIds === []) {
            return [];
        }

        return DB::table('village_vaccine_stock as village_stock')
            ->join(
                'vaccine_stock_batches as batches',
                'village_stock.batch_id',
                '=',
                'batches.batch_id'
            )
            ->leftJoin(
                'master_data_items as batch_status',
                'batches.stock_status_value_id',
                '=',
                'batch_status.id'
            )
            ->where('village_stock.village_id', $villageId)
            ->whereIn('batches.vaccine_id', $vaccineIds)
            ->whereDate('batches.expiry_date', '>=', today()->toDateString())
            ->where('village_stock.quantity_on_hand', '>', 0)
            ->where(function ($query): void {
                $query->whereNull('batches.stock_status_value_id')
                    ->orWhere('batch_status.key', 'active');
            })
            ->groupBy('batches.vaccine_id')
            ->select('batches.vaccine_id')
            ->selectRaw('SUM(village_stock.quantity_on_hand) AS available_quantity')
            ->get()
            ->mapWithKeys(fn (object $balance): array => [
                (int) $balance->vaccine_id => (int) $balance->available_quantity,
            ])
            ->all();
    }

    public function findRequest(int $requestId): VaccineRequest
    {
        $vaccineRequest = VaccineRequest::query()
            ->with([
                'village:id,name',
                'status:id,key,value,label',
                'session:session_id,session_name,session_date,village_id',
                'session.village:id,name',
                'items:request_item_id,request_id,vaccine_id,children_requiring_count,required_doses,available_stock,requested_quantity,approved_quantity,received_quantity,notes',
                'items.vaccine:vaccine_id,vaccine_name',
            ])
            ->findOrFail($requestId);

        if ($vaccineRequest->status?->key === 'rejected') {
            $rejectionLog = ActivityLog::query()
                ->where('entity_type', VaccineRequest::class)
                ->where('entity_id', $vaccineRequest->request_id)
                ->where('action', 'vaccine_request_rejected')
                ->orderByDesc('activity_log_id')
                ->first(['new_values']);

            $newValues = $rejectionLog?->new_values ?? [];
            $vaccineRequest->setAttribute(
                'rejection_reason',
                $newValues['rejection_reason'] ?? null
            );
        }

        return $vaccineRequest;
    }

    public function createRequest(
        array $data,
        int $userId,
        int $pendingStatusId
    ): VaccineRequest {
        return DB::transaction(function () use ($data, $userId, $pendingStatusId): VaccineRequest {
            $vaccineRequest = VaccineRequest::query()->create([
                'village_id' => $data['village_id'],
                'requested_by_user_id' => $userId,
                'session_id' => $data['session_id'],
                'target_children_count' => $data['target_children_count'],
                'needed_by_date' => $data['needed_by_date'],
                'status_value_id' => $pendingStatusId,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['vaccines'] as $item) {
                VaccineRequestItem::query()->create([
                    'request_id' => $vaccineRequest->request_id,
                    'vaccine_id' => $item['vaccine_id'],
                    'children_requiring_count' => $item['children_requiring_count'],
                    'required_doses' => $item['required_doses'],
                    'available_stock' => $item['available_stock'],
                    'requested_quantity' => $item['requested_quantity'],
                ]);
            }

            return $vaccineRequest;
        });
    }

    public function receiveRequest(
        int $requestId,
        int $userId,
        array $receivedQuantities
    ): VaccineRequest {
        return DB::transaction(function () use (
            $requestId,
            $userId,
            $receivedQuantities
        ): VaccineRequest {
            $vaccineRequest = VaccineRequest::query()
                ->where('requested_by_user_id', $userId)
                ->lockForUpdate()
                ->findOrFail($requestId);

            if (! $this->activeWardIds($userId)->contains((int) $vaccineRequest->village_id)) {
                throw ValidationException::withMessages([
                    'request' => 'You are no longer assigned to this village.',
                ]);
            }

            if ($vaccineRequest->status()->value('key') !== 'shipped') {
                throw ValidationException::withMessages([
                    'request' => 'Only shipped vaccine requests can be marked as received.',
                ]);
            }

            $items = $vaccineRequest->items()
                ->orderBy('vaccine_id')
                ->lockForUpdate()
                ->get();
            $itemIds = $items->pluck('request_item_id')
                ->map(fn ($id): int => (int) $id)
                ->all();
            $unknownItemIds = array_diff(
                array_map('intval', array_keys($receivedQuantities)),
                $itemIds
            );

            if ($unknownItemIds !== []) {
                throw ValidationException::withMessages([
                    'received_quantities' => 'One or more received quantities do not belong to this request.',
                ]);
            }

            $dispatches = VaccineStockTransaction::query()
                ->where('reference_type', 'vaccine_request')
                ->where('reference_id', $vaccineRequest->request_id)
                ->where('quantity_change', '<', 0)
                ->with('batch')
                ->orderBy('batch_id')
                ->lockForUpdate()
                ->get();
            $receivedTotal = 0;
                $receiptType = MasterDataItem::query()
                    ->where('key', 'receipt')
                    ->whereHas('category', fn (Builder $query) => $query
                        ->where('key', 'stock-transaction-type'))
                    ->first();

                if (! $receiptType) {
                    throw new RuntimeException(
                        'The Receipt stock transaction type is not configured.'
                    );
                }

                $receiptTypeId = (int) $receiptType->getKey();

            foreach ($items as $item) {
                $itemId = (int) $item->request_item_id;
                if (! array_key_exists($itemId, $receivedQuantities)) {
                    throw ValidationException::withMessages([
                        "received_quantities.{$itemId}" => 'Enter the actual received quantity for each vaccine.',
                    ]);
                }

                $received = (int) $receivedQuantities[$itemId];
                $itemDispatches = $dispatches->filter(fn (VaccineStockTransaction $transaction): bool =>
                    (int) $transaction->batch?->vaccine_id === (int) $item->vaccine_id
                );
                $dispatched = $itemDispatches->sum(
                    fn (VaccineStockTransaction $transaction): int =>
                        abs((int) $transaction->quantity_change)
                );

                if ($received > $dispatched) {
                    throw ValidationException::withMessages([
                        "received_quantities.{$itemId}" => "Received quantity cannot exceed the {$dispatched} doses dispatched.",
                    ]);
                }

                $item->received_quantity = $received;
                $item->save();
                $receivedTotal += $received;
                $remaining = $received;

                foreach ($itemDispatches as $dispatch) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $batchQuantity = min(
                        $remaining,
                        abs((int) $dispatch->quantity_change)
                    );
                    $batchId = (int) $dispatch->batch_id;

                    DB::table('village_vaccine_stock')->insertOrIgnore([
                        'village_id' => $vaccineRequest->village_id,
                        'batch_id' => $batchId,
                        'quantity_on_hand' => 0,
                        'updated_at' => now(),
                    ]);

                    $villageStock = VillageVaccineStock::query()
                        ->where('village_id', $vaccineRequest->village_id)
                        ->where('batch_id', $batchId)
                        ->lockForUpdate()
                        ->firstOrFail();
                    $villageStock->quantity_on_hand += $batchQuantity;
                    $villageStock->updated_at = now();
                    $villageStock->save();

                    VaccineStockTransaction::query()->create([
                        'batch_id' => $batchId,
                        'village_id' => $vaccineRequest->village_id,
                        'transaction_type_value_id' => $receiptTypeId,
                        'quantity_change' => $batchQuantity,
                        'reference_type' => 'vaccine_request_receipt',
                        'reference_id' => $vaccineRequest->request_id,
                        'performed_by_user_id' => $userId,
                        'transaction_date' => now(),
                        'notes' => 'Received for vaccine request REQ-'
                            .str_pad((string) $vaccineRequest->request_id, 5, '0', STR_PAD_LEFT),
                    ]);

                    $remaining -= $batchQuantity;
                }
            }

            if ($receivedTotal === 0) {
                throw ValidationException::withMessages([
                    'received_quantities' => 'Confirm at least one dose actually received.',
                ]);
            }

            $receivedStatus = MasterDataItem::query()
                ->where('key', 'received')
                ->where('is_active', true)
                ->whereHas('category', fn (Builder $query) => $query
                    ->where('key', 'status')
                    ->where('is_active', true))
                ->first();

            if (! $receivedStatus) {
                throw new RuntimeException(
                    'The Received vaccine request status is not configured.'
                );
            }

            $vaccineRequest->status_value_id = $receivedStatus->getKey();
            $vaccineRequest->save();

            return $vaccineRequest->fresh([
                'village:id,name',
                'status:id,key,value,label',
                'items.vaccine:vaccine_id,vaccine_name',
            ]);
        });
    }

    public function stockData(int $userId, array $filters): array
    {
        $wardIds = $this->activeWardIds($userId);
        $filteredWardIds = ! empty($filters['village_id'])
            ? $wardIds->filter(fn ($id): bool => (int) $id === (int) $filters['village_id'])
            : $wardIds;
        $today = today()->toDateString();

        $balances = DB::table('village_vaccine_stock as village_stock')
            ->join(
                'vaccine_stock_batches as batches',
                'village_stock.batch_id',
                '=',
                'batches.batch_id'
            )
            ->join('vaccines', 'batches.vaccine_id', '=', 'vaccines.vaccine_id')
            ->join('wards', 'village_stock.village_id', '=', 'wards.id')
            ->whereIn('village_stock.village_id', $filteredWardIds)
            ->when(! empty($filters['vaccine_id']), fn ($query) => $query
                ->where('vaccines.vaccine_id', $filters['vaccine_id']))
            ->groupBy(
                'village_stock.village_id',
                'wards.name',
                'vaccines.vaccine_id',
                'vaccines.vaccine_name'
            )
            ->select([
                'village_stock.village_id',
                'wards.name as village_name',
                'vaccines.vaccine_id',
                'vaccines.vaccine_name',
            ])
            ->selectRaw(
                'SUM(CASE WHEN batches.expiry_date >= ? THEN village_stock.quantity_on_hand ELSE 0 END) AS available_quantity',
                [$today]
            )
            ->selectRaw(
                'SUM(CASE WHEN batches.expiry_date < ? OR village_stock.quantity_on_hand <= batches.minimum_stock_level THEN 1 ELSE 0 END) AS low_stock_batches',
                [$today]
            )
            ->orderBy('wards.name')
            ->orderBy('vaccines.vaccine_name')
            ->get();

        $transactionTotals = DB::table('vaccine_stock_transactions as transactions')
            ->join(
                'vaccine_stock_batches as batches',
                'transactions.batch_id',
                '=',
                'batches.batch_id'
            )
            ->join('vaccines', 'batches.vaccine_id', '=', 'vaccines.vaccine_id')
            ->join(
                'master_data_items as transaction_types',
                'transactions.transaction_type_value_id',
                '=',
                'transaction_types.id'
            )
            ->whereIn('transactions.village_id', $filteredWardIds)
            ->groupBy('transactions.village_id', 'batches.vaccine_id')
            ->select([
                'transactions.village_id',
                'batches.vaccine_id',
            ])
            ->selectRaw(
                "SUM(CASE WHEN transaction_types.key = 'receipt' THEN transactions.quantity_change ELSE 0 END) AS received_quantity"
            )
            ->selectRaw(
                "SUM(CASE WHEN transaction_types.key = 'administration' THEN ABS(transactions.quantity_change) ELSE 0 END) AS administered_quantity"
            )
            ->get()
            ->keyBy(fn (object $row): string =>
                $row->village_id.':'.$row->vaccine_id
            );

        $balances->each(function (object $balance) use ($transactionTotals): void {
            $totals = $transactionTotals->get(
                $balance->village_id.':'.$balance->vaccine_id
            );
            $balance->received_quantity = (int) ($totals->received_quantity ?? 0);
            $balance->administered_quantity = (int) ($totals->administered_quantity ?? 0);
            $balance->available_quantity = (int) $balance->available_quantity;
            $balance->low_stock = (int) $balance->low_stock_batches > 0;
        });

        $transactions = VaccineStockTransaction::query()
            ->whereIn('village_id', $filteredWardIds)
            ->when(! empty($filters['vaccine_id']), fn (Builder $query) => $query
                ->whereHas('batch', fn (Builder $batchQuery) => $batchQuery
                    ->where('vaccine_id', $filters['vaccine_id'])))
            ->when(! empty($filters['date_from']), fn (Builder $query) => $query
                ->whereDate('transaction_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn (Builder $query) => $query
                ->whereDate('transaction_date', '<=', $filters['date_to']))
            ->with(config('eager.models.'.VaccineStockTransaction::class.'.eager_load', []))
            ->orderByDesc('transaction_date')
            ->orderByDesc('transaction_id')
            ->paginate(15)
            ->withQueryString();

        return [
            'villages' => Ward::query()->whereIn('id', $wardIds)->orderBy('name')->get(['id', 'name']),
            'vaccines' => Vaccine::query()
                ->whereIn('vaccine_id', DB::table('village_vaccine_stock as village_stock')
                    ->join(
                        'vaccine_stock_batches as batches',
                        'village_stock.batch_id',
                        '=',
                        'batches.batch_id'
                    )
                    ->whereIn('village_stock.village_id', $wardIds)
                    ->select('batches.vaccine_id')
                    ->distinct())
                ->orderBy('vaccine_name')
                ->get(['vaccine_id', 'vaccine_name']),
            'balances' => $balances,
            'transactions' => $transactions,
            'filters' => [
                'village_id' => $filters['village_id'] ?? '',
                'vaccine_id' => $filters['vaccine_id'] ?? '',
                'date_from' => $filters['date_from'] ?? '',
                'date_to' => $filters['date_to'] ?? '',
            ],
        ];
    }

    public function exportChunk(
        int $userId,
        array $filters,
        int $afterId,
        int $limit
    ): Collection {
        return $this->filteredRequests($userId, $filters)
            ->where('request_id', '>', $afterId)
            ->orderBy('request_id')
            ->limit($limit)
            ->get();
    }

    public function activeWardIds(int $userId): \Illuminate\Support\Collection
    {
        return HealthWorkerAssignment::query()
            ->where('health_worker_id', $userId)
            ->where('is_active', true)
            ->whereNull('ended_at')
            ->pluck('ward_id')
            ->unique()
            ->values();
    }

    public function findPendingStatus(): ?MasterDataItem
    {
        return MasterDataItem::query()
            ->where('key', 'pending')
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'status'))
            ->first();
    }

    private function filteredRequests(int $userId, array $filters): Builder
    {
        return VaccineRequest::query()
            ->where('requested_by_user_id', $userId)
            ->with([
                'village:id,name',
                'status:id,key,value,label',
                'session:session_id,session_name,session_date,village_id',
                'items.vaccine:vaccine_id,vaccine_name',
            ])
            ->when(! empty($filters['search']), function (Builder $query) use ($filters): void {
                $search = trim($filters['search']);
                $requestId = preg_replace('/^REQ-?/i', '', $search);

                $query->where(function (Builder $query) use ($search, $requestId): void {
                    if ($requestId !== '' && ctype_digit($requestId)) {
                        $query->where('request_id', (int) $requestId)
                            ->orWhereHas('items.vaccine', fn (Builder $vaccineQuery) => $vaccineQuery
                                ->where('vaccine_name', 'like', '%'.$search.'%'));
                    } else {
                        $query->whereHas('items.vaccine', fn (Builder $vaccineQuery) => $vaccineQuery
                            ->where('vaccine_name', 'like', '%'.$search.'%'));
                    }
                });
            })
            ->when(! empty($filters['village_id']), fn (Builder $query) => $query->where('village_id', $filters['village_id']))
            ->when(! empty($filters['status']), fn (Builder $query) => $query->whereHas('status', fn (Builder $statusQuery) => $statusQuery
                ->where('key', $filters['status'])))
            ->when(! empty($filters['date_from']), fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['date_to']));
    }

    private function requestableSessionsQuery(int $userId): Builder
    {
        $wardIds = $this->activeWardIds($userId);

        return VaccinationSession::query()
            ->where('created_by_user_id', $userId)
            ->whereIn('village_id', $wardIds)
            ->whereDate('session_date', '>=', today()->toDateString())
            ->whereDoesntHave('vaccineRequest')
            ->where(function (Builder $query): void {
                $query->whereNull('status_value_id')
                    ->orWhereHas('status', fn (Builder $statusQuery) => $statusQuery
                        ->where('key', 'planned'));
            });
    }
}
