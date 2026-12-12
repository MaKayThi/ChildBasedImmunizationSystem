<?php

namespace App\Http\Controllers\Web;

use App\Models\VaccineStockBatch;
use App\Http\Controllers\Controller;
use App\Http\Requests\VaccineManagementRequest;
use App\Services\VaccineManagementService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class VaccineManagementController extends Controller
{
    private const DEFAULT_MINIMUM_STOCK_LEVEL = 500;

    private VaccineManagementService $vaccineService;

    public function __construct(VaccineManagementService $service)
    {
        $this->vaccineService = $service;

        parent::__construct($service);
    }

    public function create(): View
    {
        $this->authorize('create', VaccineStockBatch::class);
        return view('vaccines.create', [
            'vaccines' => $this->vaccineService->activeVaccines(),
            'defaultMinimumStockLevel' => self::DEFAULT_MINIMUM_STOCK_LEVEL,
        ]);
    }

    public function storeStockBatch(VaccineManagementRequest $request): RedirectResponse
    {
        $this->authorize('create', VaccineStockBatch::class);
        $validated = $request->validated();

        $this->vaccineService->createStockBatch($validated);

        return redirect()
            ->route('role.vaccines.index')
            ->with('success', 'Vaccine stock batch added successfully.');
    }

    public function __invoke(VaccineManagementRequest $request): View
    {
        $this->authorize('viewAny', VaccineStockBatch::class);
        $filters = $request->validated();

        return view(
            'vaccines.index',
            $this->vaccineService->inventoryData($filters)
        );
    }
}
