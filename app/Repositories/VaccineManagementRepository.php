<?php

namespace App\Repositories;

use App\Contracts\VaccineManagementInterface;
use App\Models\Vaccine;
use App\Models\VaccineStock;
use App\Models\VaccineStockBatch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class VaccineManagementRepository extends BaseRepository implements VaccineManagementInterface
{
    private const DEFAULT_MINIMUM_STOCK_LEVEL = 500;

    public function __construct()
    {
        parent::__construct('VaccineStockBatch');
    }

    public function activeVaccines(): Collection
    {
        return Vaccine::query()
            ->where('is_active', true)
            ->orderBy('vaccine_name')
            ->get(['vaccine_id', 'vaccine_name']);
    }

    public function createStockBatch(array $data): VaccineStockBatch
    {
        return DB::transaction(function () use ($data): VaccineStockBatch {
            $batch = VaccineStockBatch::query()->create([
                'vaccine_id' => $data['vaccine_id'],
                'batch_number' => trim($data['batch_number']),
                'manufacture_date' => $data['manufacture_date'] ?? null,
                'expiry_date' => $data['expiry_date'],
                'received_date' => $data['received_date'],
                'minimum_stock_level' => $data['minimum_stock_level']
                    ?? self::DEFAULT_MINIMUM_STOCK_LEVEL,
            ]);

            $stock = new VaccineStock([
                'batch_id' => $batch->batch_id,
                'quantity_on_hand' => $data['quantity_on_hand'],
            ]);

            $stock->updated_at = now();
            $stock->save();

            return $batch;
        });
    }

    public function inventoryData(array $filters): array
    {
        $today = now()->startOfDay();
        $expiryWindow = $today->copy()->addDays(90);

        $validStockQuery = DB::table('vaccine_stock_batches')
            ->leftJoin(
                'vaccine_stock',
                'vaccine_stock_batches.batch_id',
                '=',
                'vaccine_stock.batch_id'
            )
            ->whereDate(
                'vaccine_stock_batches.expiry_date',
                '>=',
                $today->toDateString()
            );

        $inventoryQuery = DB::table('vaccine_stock_batches')
            ->join(
                'vaccines',
                'vaccine_stock_batches.vaccine_id',
                '=',
                'vaccines.vaccine_id'
            )
            ->leftJoin(
                'vaccine_stock',
                'vaccine_stock_batches.batch_id',
                '=',
                'vaccine_stock.batch_id'
            )
            ->select([
                'vaccine_stock_batches.batch_id',
                'vaccine_stock_batches.batch_number',
                'vaccine_stock_batches.expiry_date',
                'vaccine_stock_batches.minimum_stock_level',
                'vaccines.vaccine_name',
            ])
            ->selectRaw(
                'COALESCE(vaccine_stock.quantity_on_hand, 0) AS quantity_on_hand'
            );

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $inventoryQuery->where(function (Builder $query) use ($search): void {
                $query->where('vaccines.vaccine_name', 'like', "%{$search}%")
                    ->orWhere(
                        'vaccine_stock_batches.batch_number',
                        'like',
                        "%{$search}%"
                    );
            });
        }

        $filter = $filters['status'] ?? '';

        if ($filter === 'low') {
            $inventoryQuery
                ->whereDate(
                    'vaccine_stock_batches.expiry_date',
                    '>=',
                    $today->toDateString()
                )
                ->whereRaw(
                    'COALESCE(vaccine_stock.quantity_on_hand, 0) <= vaccine_stock_batches.minimum_stock_level'
                );
        } elseif ($filter === 'expiring') {
            $inventoryQuery->whereBetween(
                'vaccine_stock_batches.expiry_date',
                [
                    $today->toDateString(),
                    $expiryWindow->toDateString(),
                ]
            );
        }

        $lowStockCount = (clone $validStockQuery)
            ->whereRaw(
                'COALESCE(vaccine_stock.quantity_on_hand, 0) <= vaccine_stock_batches.minimum_stock_level'
            )
            ->count();

        $expiringCount = (clone $validStockQuery)
            ->whereDate(
                'vaccine_stock_batches.expiry_date',
                '<=',
                $expiryWindow->toDateString()
            )
            ->count();

        $pendingRequests = DB::table('vaccine_requests')
            ->join(
                'master_data_items',
                'vaccine_requests.status_value_id',
                '=',
                'master_data_items.id'
            )
            ->where('master_data_items.key', 'pending')
            ->count();

        $lowStockAlert = (clone $validStockQuery)
            ->join(
                'vaccines',
                'vaccine_stock_batches.vaccine_id',
                '=',
                'vaccines.vaccine_id'
            )
            ->whereRaw(
                'COALESCE(vaccine_stock.quantity_on_hand, 0) <= vaccine_stock_batches.minimum_stock_level'
            )
            ->orderByRaw(
                'COALESCE(vaccine_stock.quantity_on_hand, 0) ASC'
            )
            ->select([
                'vaccines.vaccine_name',
                'vaccine_stock_batches.batch_number',
                'vaccine_stock_batches.minimum_stock_level',
            ])
            ->selectRaw(
                'COALESCE(vaccine_stock.quantity_on_hand, 0) AS quantity_on_hand'
            )
            ->first();

        $expiringAlert = (clone $validStockQuery)
            ->join(
                'vaccines',
                'vaccine_stock_batches.vaccine_id',
                '=',
                'vaccines.vaccine_id'
            )
            ->whereDate(
                'vaccine_stock_batches.expiry_date',
                '<=',
                $expiryWindow->toDateString()
            )
            ->orderBy('vaccine_stock_batches.expiry_date')
            ->select([
                'vaccines.vaccine_name',
                'vaccine_stock_batches.batch_number',
                'vaccine_stock_batches.expiry_date',
            ])
            ->first();

        $stockByVaccine = DB::table('vaccines')
            ->leftJoin('vaccine_stock_batches', function ($join) use ($today): void {
                $join->on(
                    'vaccines.vaccine_id',
                    '=',
                    'vaccine_stock_batches.vaccine_id'
                )->whereDate(
                    'vaccine_stock_batches.expiry_date',
                    '>=',
                    $today->toDateString()
                );
            })
            ->leftJoin(
                'vaccine_stock',
                'vaccine_stock_batches.batch_id',
                '=',
                'vaccine_stock.batch_id'
            )
            ->where('vaccines.is_active', true)
            ->groupBy('vaccines.vaccine_id', 'vaccines.vaccine_name')
            ->select('vaccines.vaccine_name')
            ->selectRaw(
                'COALESCE(SUM(vaccine_stock.quantity_on_hand), 0) AS available_doses'
            )
            ->orderByDesc('available_doses')
            ->limit(5)
            ->get();

        $availableDoses = (int) (clone $validStockQuery)
            ->sum(DB::raw('COALESCE(vaccine_stock.quantity_on_hand, 0)'));

        return [
            'stats' => [
                'available_doses' => $availableDoses,
                'low_stock' => $lowStockCount,
                'expiring_soon' => $expiringCount,
                'pending_requests' => $pendingRequests,
            ],
            'batches' => $inventoryQuery
                ->orderBy('vaccine_stock_batches.expiry_date')
                ->paginate(8)
                ->withQueryString(),
            'stockByVaccine' => $stockByVaccine,
            'maxVaccineStock' => max(
                1,
                (int) $stockByVaccine->max('available_doses')
            ),
            'lowStockAlert' => $lowStockAlert,
            'expiringAlert' => $expiringAlert,
            'filters' => [
                'search' => $search,
                'status' => in_array($filter, ['low', 'expiring'], true)
                    ? $filter
                    : '',
            ],
        ];
    }
}
