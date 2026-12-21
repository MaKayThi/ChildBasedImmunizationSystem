<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ward;
use App\Services\VillageService;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\VillageManagementRequest;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VillageController extends Controller
{
    private VillageService $villageService;

    public function __construct(VillageService $service)
    {
        $this->villageService = $service;

        parent::__construct($service);
    }

    public function villagesIndex(VillageManagementRequest $request): View
{
    $this->authorize('viewAny', Ward::class);
    $filters = $request->validated();

    return view('villages.index', [
        'villages' => $this->villageService->villagesForIndex($filters),
        'townships' => $this->villageService->townshipsForVillage(),
        'filters' => $filters,
        'stats' => $this->villageService->villageStats(),
    ]);
}

    public function create(): View
    {
        $this->authorize('create', Ward::class);
        return view('villages.create', [
            'townships' => $this->villageService->townshipsForVillage(),
        ]);
    }

    public function storeVillage(VillageManagementRequest $request): RedirectResponse
{
    $this->authorize('create', Ward::class);
    $validated = $request->validated();

    $this->villageService->createVillage($validated);

    return redirect()
        ->route('role.villages.index')
        ->with('success', 'Village added successfully.');
}

     public function showVillage(string $roleSlug, Ward $ward): View
     {
            $this->authorize('view', $ward);
    return view('villages.show', [
        'village' => $this->villageService->villageDetails($ward),
    ]);
    }
    
    public function export(VillageManagementRequest $request): StreamedResponse
{
    $this->authorize('export', Ward::class);
    $filters = $request->validated();

    $query = $this->villageService->villagesForExport($filters);

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, [
                'Village ID',
                'Village name',
                'Parent ward / village tract',
                'Local name',
                'State',
                'District',
                'Township',
            ]);

            foreach ($query->cursor() as $village) {
                fputcsv($output, [
                    $village->source_id,
                    $village->name,
                    $village->parent_area_name,
                    $village->name_local,
                    $village->state_name,
                    $village->district_name,
                    $village->township_name,
                ]);
            }

            fclose($output);
        }, 'cbims-villages.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
