<?php

namespace App\Repositories;

use App\Contracts\VaccineRequestInterface;
use App\Models\ActivityLog;
use App\Models\MasterDataItem;
use App\Models\Vaccine;
use App\Models\VaccineRequest;
use App\Models\VaccineStock;
use App\Models\VaccineStockBatch;
use App\Models\VaccineStockTransaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class VaccineRequestRepository extends BaseRepository implements VaccineRequestInterface
{
    private const DEFAULT_STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'partially_approved' => 'Partially Approved',
        'rejected' => 'Rejected',
        'shipped' => 'Shipped',
        'received' => 'Received',
    ];

    public function __construct()
    {
        parent::__construct('VaccineRequest');
    }

    public function requestsForIndex(array $filters): array
    {
        $statusCounts = $this->statusCounts();

        return [
            'requests' => $this->filteredRequests($filters)
                ->orderByDesc('request_id')
                ->paginate(10)
                ->withQueryString(),

            'stats' => [
                'total' => VaccineRequest::query()->count(),
                'pending' => $statusCounts->get('pending', 0),
                'approved' => $statusCounts->get('approved', 0),
                'awaiting_receipt' => $statusCounts->get('shipped', 0),
            ],

            'statusCounts' => $statusCounts,
            'statusOptions' => $this->statusOptions(),

            'villages' => DB::table('wards')
                ->whereIn('id', DB::table('vaccine_requests')->select('village_id'))
                ->orderBy('name')
                ->get(['id', 'name']),

            'vaccines' => Vaccine::query()
                ->whereIn(
                    'vaccine_id',
                    DB::table('vaccine_request_items')->select('vaccine_id')
                )
                ->orderBy('vaccine_name')
                ->get(['vaccine_id', 'vaccine_name']),

            'filters' => [
                'search' => $filters['search'] ?? '',
                'village_id' => $filters['village_id'] ?? '',
                'vaccine_id' => $filters['vaccine_id'] ?? '',
                'status' => $filters['status'] ?? '',
                'needed_by' => $filters['needed_by'] ?? '',
            ],
        ];
    }

    public function findRequest(int $requestId): VaccineRequest
    {
        return $this->getModelInstance()
            ->newQuery()
            ->with($this->getEagerLoads())
            ->findOrFail($requestId);
    }

    public function requestsForExport(array $filters): Builder
    {
        return $this->filteredRequests($filters);
    }

    public function approveRequest(
        int $requestId,
        array $approvedQuantities
    ): VaccineRequest {
        return DB::transaction(function () use (
            $requestId,
            $approvedQuantities
        ): VaccineRequest {
            $vaccineRequest = VaccineRequest::query()
                ->lockForUpdate()
                ->findOrFail($requestId);

            $this->ensureRequestStatus($vaccineRequest, 'pending');

            $items = $vaccineRequest->items()
                ->orderBy('request_item_id')
                ->lockForUpdate()
                ->get();

            $itemIds = $items->pluck('request_item_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $unknownItemIds = array_diff(
                array_map('intval', array_keys($approvedQuantities)),
                $itemIds
            );

            if (! empty($unknownItemIds)) {
                throw ValidationException::withMessages([
                    'approved_quantities' => 'One or more request items do not belong to this request.',
                ]);
            }

            $totalApproved = 0;
            $allFullyApproved = true;
            $oldQuantities = [];
            $newQuantities = [];

            foreach ($items as $item) {
                $itemId = (int) $item->request_item_id;
                $requested = (int) $item->requested_quantity;
                $approved = (int) ($approvedQuantities[$itemId] ?? 0);

                if ($approved < 0 || $approved > $requested) {
                    throw ValidationException::withMessages([
                        "approved_quantities.{$itemId}" =>
                            "The approved quantity must be between 0 and {$requested}.",
                    ]);
                }

                $oldQuantities[$itemId] = $item->approved_quantity;
                $newQuantities[$itemId] = $approved;

                $item->approved_quantity = $approved;
                $item->save();

                $totalApproved += $approved;

                if ($approved !== $requested) {
                    $allFullyApproved = false;
                }
            }

            if ($totalApproved === 0) {
                throw ValidationException::withMessages([
                    'approved_quantities' =>
                        'At least one dose must be approved. Reject the request if no doses can be approved.',
                ]);
            }

            $newStatus = $allFullyApproved
                ? 'approved'
                : 'partially_approved';

            $oldStatus = $this->statusKeyForId(
                $vaccineRequest->status_value_id
            );

            $vaccineRequest->status_value_id = $this->masterDataItemId(
                'status',
                $newStatus
            );

            $vaccineRequest->save();

            $this->writeAuditLog(
                $newStatus === 'approved'
                    ? 'vaccine_request_approved'
                    : 'vaccine_request_partially_approved',
                $vaccineRequest,
                [
                    'status' => $oldStatus,
                    'approved_quantities' => $oldQuantities,
                ],
                [
                    'status' => $newStatus,
                    'approved_quantities' => $newQuantities,
                ]
            );

            return $vaccineRequest->fresh($this->getEagerLoads());
        });
    }

    public function rejectRequest(
        int $requestId,
        string $reason
    ): VaccineRequest {
        return DB::transaction(function () use (
            $requestId,
            $reason
        ): VaccineRequest {
            $vaccineRequest = VaccineRequest::query()
                ->lockForUpdate()
                ->findOrFail($requestId);

            $this->ensureRequestStatus($vaccineRequest, 'pending');

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'A rejection reason is required.',
                ]);
            }

            $oldStatus = $this->statusKeyForId(
                $vaccineRequest->status_value_id
            );

            $vaccineRequest->status_value_id = $this->masterDataItemId(
                'status',
                'rejected'
            );

            $vaccineRequest->save();

            $this->writeAuditLog(
                'vaccine_request_rejected',
                $vaccineRequest,
                ['status' => $oldStatus],
                [
                    'status' => 'rejected',
                    'rejection_reason' => $reason,
                ]
            );

            return $vaccineRequest->fresh($this->getEagerLoads());
        });
    }

    public function dispatchRequest(
        int $requestId,
        int $performedByUserId
    ): VaccineRequest {
        return DB::transaction(function () use (
            $requestId,
            $performedByUserId
        ): VaccineRequest {
            $vaccineRequest = VaccineRequest::query()
                ->lockForUpdate()
                ->findOrFail($requestId);

            $currentStatus = $this->statusKeyForId(
                $vaccineRequest->status_value_id
            );

            if (! in_array($currentStatus, ['approved', 'partially_approved'], true)) {
                throw ValidationException::withMessages([
                    'request' => 'Only approved or partially approved requests can be dispatched.',
                ]);
            }

            $items = $vaccineRequest->items()
                ->orderBy('vaccine_id')
                ->orderBy('request_item_id')
                ->lockForUpdate()
                ->get();

            $dispatchTypeId = $this->masterDataItemId(
                'stock-transaction-type',
                'dispatch'
            );

            $dispatchedQuantities = [];

            foreach ($items as $item) {
                $remaining = (int) $item->approved_quantity;

                if ($remaining <= 0) {
                    continue;
                }

                $dispatchedQuantities[$item->request_item_id] = $remaining;

                // FEFO: use the eligible batch with the earliest expiry date first.
                $batches = VaccineStockBatch::query()
                    ->where('vaccine_id', $item->vaccine_id)
                    ->whereDate('expiry_date', '>=', now()->toDateString())
                    ->orderBy('expiry_date')
                    ->orderBy('batch_id')
                    ->lockForUpdate()
                    ->get();

                foreach ($batches as $batch) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $stock = VaccineStock::query()
                        ->where('batch_id', $batch->batch_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $stock || (int) $stock->quantity_on_hand <= 0) {
                        continue;
                    }

                    $deduct = min(
                        $remaining,
                        (int) $stock->quantity_on_hand
                    );

                    $stock->quantity_on_hand -= $deduct;
                    $stock->updated_at = now();
                    $stock->save();

                    VaccineStockTransaction::query()->create([
                        'batch_id' => $batch->batch_id,
                        'transaction_type_value_id' => $dispatchTypeId,
                        'quantity_change' => -$deduct,
                        'reference_type' => 'vaccine_request',
                        'reference_id' => $vaccineRequest->request_id,
                        'performed_by_user_id' => $performedByUserId,
                        'transaction_date' => now(),
                        'notes' => 'Dispatched for vaccine request REQ-'
                            .str_pad(
                                (string) $vaccineRequest->request_id,
                                5,
                                '0',
                                STR_PAD_LEFT
                            ),
                    ]);

                    $remaining -= $deduct;
                }

                if ($remaining > 0) {
                    throw ValidationException::withMessages([
                        'stock' => "Insufficient unexpired stock for {$item->vaccine->vaccine_name}. Additional doses needed: {$remaining}.",
                    ]);
                }
            }

            if (empty($dispatchedQuantities)) {
                throw ValidationException::withMessages([
                    'request' => 'There are no approved doses available to dispatch.',
                ]);
            }

            $vaccineRequest->status_value_id = $this->masterDataItemId(
                'status',
                'shipped'
            );

            $vaccineRequest->save();

            $this->writeAuditLog(
                'vaccine_request_dispatched',
                $vaccineRequest,
                ['status' => $currentStatus],
                [
                    'status' => 'shipped',
                    'dispatched_quantities' => $dispatchedQuantities,
                ]
            );

            return $vaccineRequest->fresh($this->getEagerLoads());
        });
    }

    private function filteredRequests(array $filters): Builder
    {
        $query = $this->getModelInstance()
            ->newQuery()
            ->with($this->getEagerLoads());

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $requestId = preg_replace('/^REQ-?/i', '', $search);

            $query->where(function (Builder $query) use (
                $search,
                $requestId
            ): void {
                if ($requestId !== '' && ctype_digit($requestId)) {
                    $query->where('request_id', (int) $requestId)
                        ->orWhereHas('requester', function (
                            Builder $requesterQuery
                        ) use ($search): void {
                            $this->searchRequester($requesterQuery, $search);
                        });
                } else {
                    $query->whereHas('requester', function (
                        Builder $requesterQuery
                    ) use ($search): void {
                        $this->searchRequester($requesterQuery, $search);
                    });
                }
            });
        }

        if (! empty($filters['village_id'])) {
            $query->where('village_id', $filters['village_id']);
        }

        if (! empty($filters['vaccine_id'])) {
            $query->whereHas(
                'items',
                fn (Builder $itemsQuery) => $itemsQuery->where(
                    'vaccine_id',
                    $filters['vaccine_id']
                )
            );
        }

        if (! empty($filters['status'])) {
            $query->whereHas(
                'status',
                fn (Builder $statusQuery) => $statusQuery->where(
                    'key',
                    $filters['status']
                )
            );
        }

        if (! empty($filters['needed_by'])) {
            $query->whereDate('needed_by_date', $filters['needed_by']);
        }

        return $query;
    }

    private function searchRequester(Builder $query, string $search): void
    {
        $like = "%{$search}%";

        $query->where(function (Builder $query) use ($like): void {
            $query->where('first_name', 'like', $like)
                ->orWhere('middle_name', 'like', $like)
                ->orWhere('last_name', 'like', $like)
                ->orWhere('email', 'like', $like);
        });
    }

    private function statusCounts(): Collection
    {
        return DB::table('vaccine_requests')
            ->leftJoin(
                'master_data_items',
                'vaccine_requests.status_value_id',
                '=',
                'master_data_items.id'
            )
            ->select('master_data_items.key')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('master_data_items.key')
            ->get()
            ->mapWithKeys(fn ($row) => [
                strtolower($row->key ?? 'unassigned') => (int) $row->total,
            ]);
    }

    private function statusOptions(): Collection
    {
        $options = collect(self::DEFAULT_STATUSES);

        $usedStatusIds = DB::table('vaccine_requests')
            ->whereNotNull('status_value_id')
            ->select('status_value_id');

        MasterDataItem::query()
            ->whereIn('id', $usedStatusIds)
            ->whereHas(
                'category',
                fn (Builder $query) => $query->where('key', 'status')
            )
            ->orderBy('sort_order')
            ->get(['key', 'value', 'label'])
            ->each(function (MasterDataItem $item) use ($options): void {
                $key = strtolower($item->key);

                $options->put(
                    $key,
                    $item->label ?: $item->value ?: Str::headline($key)
                );
            });

        return $options->sortKeys();
    }

    private function masterDataItemId(
        string $categoryKey,
        string $itemKey
    ): int {
        $item = MasterDataItem::query()
            ->where('key', $itemKey)
            ->whereHas(
                'category',
                fn (Builder $query) => $query->where('key', $categoryKey)
            )
            ->first();

        if (! $item) {
            throw new RuntimeException(
                "Master data item '{$itemKey}' was not found in category '{$categoryKey}'."
            );
        }

        return (int) $item->id;
    }

    private function statusKeyForId(?int $statusId): ?string
    {
        if (! $statusId) {
            return null;
        }

        return MasterDataItem::query()
            ->whereKey($statusId)
            ->whereHas(
                'category',
                fn (Builder $query) => $query->where('key', 'status')
            )
            ->value('key');
    }

    private function ensureRequestStatus(
        VaccineRequest $vaccineRequest,
        string $expectedStatus
    ): void {
        if ($this->statusKeyForId($vaccineRequest->status_value_id) !== $expectedStatus) {
            throw ValidationException::withMessages([
                'request' => "This request is no longer pending and cannot be {$expectedStatus}.",
            ]);
        }
    }

    private function writeAuditLog(
        string $action,
        VaccineRequest $vaccineRequest,
        array $oldValues,
        array $newValues
    ): void {
        ActivityLog::query()->create([
            'user_id' => Auth::id(),
            'action' => $action,
            'entity_type' => VaccineRequest::class,
            'entity_id' => $vaccineRequest->request_id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
