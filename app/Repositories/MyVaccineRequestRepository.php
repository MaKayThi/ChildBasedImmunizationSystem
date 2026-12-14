<?php

namespace App\Repositories;

use App\Contracts\MyVaccineRequestInterface;
use App\Models\HealthWorkerAssignment;
use App\Models\MasterDataItem;
use App\Models\Vaccine;
use App\Models\VaccineRequest;
use App\Models\VaccineRequestItem;
use App\Models\Ward;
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
        $wardIds = $this->activeWardIds($userId);

        return [
            'villages' => Ward::query()
                ->whereIn('id', $wardIds)
                ->orderBy('name')
                ->get(['id', 'name']),
            'vaccines' => Vaccine::query()
                ->where('is_active', true)
                ->orderBy('vaccine_name')
                ->get(['vaccine_id', 'vaccine_name']),
        ];
    }

    public function findRequest(int $requestId): VaccineRequest
    {
        return VaccineRequest::query()
            ->with([
                'village:id,name',
                'status:id,key,value,label',
                'items.vaccine:vaccine_id,vaccine_name',
            ])
            ->findOrFail($requestId);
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
                'needed_by_date' => $data['needed_by_date'],
                'status_value_id' => $pendingStatusId,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['vaccines'] as $item) {
                VaccineRequestItem::query()->create([
                    'request_id' => $vaccineRequest->request_id,
                    'vaccine_id' => $item['vaccine_id'],
                    'requested_quantity' => $item['requested_quantity'],
                ]);
            }

            return $vaccineRequest;
        });
    }

    public function receiveRequest(int $requestId, int $userId): VaccineRequest
    {
        return DB::transaction(function () use ($requestId, $userId): VaccineRequest {
            $vaccineRequest = VaccineRequest::query()
                ->where('requested_by_user_id', $userId)
                ->lockForUpdate()
                ->findOrFail($requestId);

            if ($vaccineRequest->status()->value('key') !== 'shipped') {
                throw ValidationException::withMessages([
                    'request' => 'Only shipped vaccine requests can be marked as received.',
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
}
