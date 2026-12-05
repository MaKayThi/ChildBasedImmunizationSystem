<?php

namespace App\Http\Controllers\Web;

use App\Models\Vaccine;
use App\Models\VaccineStock;
use App\Models\VaccineStockBatch;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VaccineManagementController
{
    private const DEFAULT_MINIMUM_STOCK_LEVEL = 500;

    public function create(): View
    {
        return view('vaccines.create', [
            'vaccines' => Vaccine::query()
                ->where('is_active', true)
                ->orderBy('vaccine_name')
                ->get(['vaccine_id', 'vaccine_name']),
            'defaultMinimumStockLevel' => self::DEFAULT_MINIMUM_STOCK_LEVEL,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vaccine_id' => [
                'required',
                'integer',
                Rule::exists('vaccines', 'vaccine_id')->where('is_active', true),
            ],
            'batch_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('vaccine_stock_batches', 'batch_number')
                    ->where(fn ($query) => $query->where('vaccine_id', $request->input('vaccine_id'))),
            ],
            'manufacture_date' => ['nullable', 'date', 'before_or_equal:today'],
            'expiry_date' => ['required', 'date', 'after:today', 'after_or_equal:manufacture_date'],
            'received_date' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:manufacture_date', 'before_or_equal:expiry_date'],
            'quantity_on_hand' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'minimum_stock_level' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
        ]);

        DB::transaction(function () use ($validated): void {
            $batch = VaccineStockBatch::query()->create([
                'vaccine_id' => $validated['vaccine_id'],
                'batch_number' => trim($validated['batch_number']),
                'manufacture_date' => $validated['manufacture_date'] ?? null,
                'expiry_date' => $validated['expiry_date'],
                'received_date' => $validated['received_date'],
                'minimum_stock_level' => $validated['minimum_stock_level'] ?? self::DEFAULT_MINIMUM_STOCK_LEVEL,
            ]);

            $stock = new VaccineStock([
                'batch_id' => $batch->batch_id,
                'quantity_on_hand' => $validated['quantity_on_hand'],
            ]);
            $stock->updated_at = now();
            $stock->save();
        });

        return redirect()
            ->route('role.vaccines.index')
            ->with('success', 'Vaccine stock batch added successfully.');
    }

    public function __invoke(Request $request): View
    {
        $today = now()->startOfDay();
        $expiryWindow = $today->copy()->addDays(90);

        $validStockQuery = DB::table('vaccine_stock_batches')
            ->leftJoin('vaccine_stock', 'vaccine_stock_batches.batch_id', '=', 'vaccine_stock.batch_id')
            ->whereDate('vaccine_stock_batches.expiry_date', '>=', $today->toDateString());

        $inventoryQuery = DB::table('vaccine_stock_batches')
            ->join('vaccines', 'vaccine_stock_batches.vaccine_id', '=', 'vaccines.vaccine_id')
            ->leftJoin('vaccine_stock', 'vaccine_stock_batches.batch_id', '=', 'vaccine_stock.batch_id')
            ->select([
                'vaccine_stock_batches.batch_id',
                'vaccine_stock_batches.batch_number',
                'vaccine_stock_batches.expiry_date',
                'vaccine_stock_batches.minimum_stock_level',
                'vaccines.vaccine_name',
            ])
            ->selectRaw('COALESCE(vaccine_stock.quantity_on_hand, 0) AS quantity_on_hand');

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $inventoryQuery->where(function (Builder $query) use ($search): void {
                $query->where('vaccines.vaccine_name', 'like', "%{$search}%")
                    ->orWhere('vaccine_stock_batches.batch_number', 'like', "%{$search}%");
            });
        }

        $filter = $request->query('status');
        if ($filter === 'low') {
            $inventoryQuery
                ->whereDate('vaccine_stock_batches.expiry_date', '>=', $today->toDateString())
                ->whereRaw('COALESCE(vaccine_stock.quantity_on_hand, 0) <= vaccine_stock_batches.minimum_stock_level');
        } elseif ($filter === 'expiring') {
            $inventoryQuery->whereBetween('vaccine_stock_batches.expiry_date', [
                $today->toDateString(),
                $expiryWindow->toDateString(),
            ]);
        }

        $lowStockCount = (clone $validStockQuery)
            ->whereRaw('COALESCE(vaccine_stock.quantity_on_hand, 0) <= vaccine_stock_batches.minimum_stock_level')
            ->count();

        $expiringCount = (clone $validStockQuery)
            ->whereDate('vaccine_stock_batches.expiry_date', '<=', $expiryWindow->toDateString())
            ->count();

        $pendingRequests = DB::table('vaccine_requests')
            ->join('master_data_items', 'vaccine_requests.status_value_id', '=', 'master_data_items.id')
            ->where('master_data_items.key', 'pending')
            ->count();

        $lowStockAlert = (clone $validStockQuery)
            ->join('vaccines', 'vaccine_stock_batches.vaccine_id', '=', 'vaccines.vaccine_id')
            ->whereRaw('COALESCE(vaccine_stock.quantity_on_hand, 0) <= vaccine_stock_batches.minimum_stock_level')
            ->orderByRaw('COALESCE(vaccine_stock.quantity_on_hand, 0) ASC')
            ->select('vaccines.vaccine_name', 'vaccine_stock_batches.batch_number', 'vaccine_stock_batches.minimum_stock_level')
            ->selectRaw('COALESCE(vaccine_stock.quantity_on_hand, 0) AS quantity_on_hand')
            ->first();

        $expiringAlert = (clone $validStockQuery)
            ->join('vaccines', 'vaccine_stock_batches.vaccine_id', '=', 'vaccines.vaccine_id')
            ->whereDate('vaccine_stock_batches.expiry_date', '<=', $expiryWindow->toDateString())
            ->orderBy('vaccine_stock_batches.expiry_date')
            ->select('vaccines.vaccine_name', 'vaccine_stock_batches.batch_number', 'vaccine_stock_batches.expiry_date')
            ->first();

        $stockByVaccine = DB::table('vaccines')
            ->leftJoin('vaccine_stock_batches', function ($join) use ($today): void {
                $join->on('vaccines.vaccine_id', '=', 'vaccine_stock_batches.vaccine_id')
                    ->whereDate('vaccine_stock_batches.expiry_date', '>=', $today->toDateString());
            })
            ->leftJoin('vaccine_stock', 'vaccine_stock_batches.batch_id', '=', 'vaccine_stock.batch_id')
            ->where('vaccines.is_active', true)
            ->groupBy('vaccines.vaccine_id', 'vaccines.vaccine_name')
            ->select('vaccines.vaccine_name')
            ->selectRaw('COALESCE(SUM(vaccine_stock.quantity_on_hand), 0) AS available_doses')
            ->orderByDesc('available_doses')
            ->limit(5)
            ->get();

        $availableDoses = (int) (clone $validStockQuery)
            ->sum(DB::raw('COALESCE(vaccine_stock.quantity_on_hand, 0)'));

        return view('vaccines.index', [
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
            'maxVaccineStock' => max(1, (int) $stockByVaccine->max('available_doses')),
            'lowStockAlert' => $lowStockAlert,
            'expiringAlert' => $expiringAlert,
            'filters' => [
                'search' => $search,
                'status' => in_array($filter, ['low', 'expiring'], true) ? $filter : '',
            ],
        ]);
    }
}
