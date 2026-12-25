<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\MyVillagesRequest;
use App\Services\MyVillagesService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MyVillagesController extends Controller
{
    private MyVillagesService $myVillagesService;

    public function __construct(MyVillagesService $service)
    {
        $this->myVillagesService = $service;

        parent::__construct($service);
    }

    public function myVillagesIndex(MyVillagesRequest $request): View
    {
        $this->authorize('view-assigned-villages');

        $userId = (int) $request->user()->getKey();
        $filters = $request->validated();

        $villages = $this->myVillagesService->paginateVillages($userId, $filters);

        return view('health-workers.my-villages.index', [
            'villages' => $villages,
            'assignedWards' => $this->myVillagesService->assignedWards($userId),
            'filters' => $filters,
            'stats' => $this->myVillagesService->summary($userId),
        ]);
    }

    public function myVillageShow(MyVillagesRequest $request, string $roleSlug, int $ward): View
    {
        $userId = (int) $request->user()->getKey();

        $assignedWard = $this->myVillagesService->findAssignedWard($userId, $ward);

        abort_unless($assignedWard, 404);

        $this->authorize('view-assigned-village', $assignedWard);

        $village = $this->myVillagesService->findAssignedVillage($userId, $ward);

        abort_unless($village, 404);

        return view('health-workers.my-villages.show', [
            'village' => $village,
            'children' => $this->myVillagesService->childrenInVillage($userId, $ward),
            'upcomingSessions' => $this->myVillagesService->upcomingSessions($userId, $ward),
        ]);
    }

    public function myVillagesExport(MyVillagesRequest $request): StreamedResponse
    {
        $this->authorize('view-assigned-villages');

        $userId = (int) $request->user()->getKey();
        $filters = $request->validated();

        $villages = $this->myVillagesService->villagesForExport($userId, $filters);

        return response()->streamDownload(function () use ($villages): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, [
                'Village',
                'Township',
                'Households',
                'Children',
                'Up-to-date coverage',
                'Children Due',
                'Next Session',
                'Status',
            ]);

            foreach ($villages as $village) {
                fputcsv($output, [
                    $village->village_name,
                    $village->township_name,
                    $village->households,
                    $village->children_count,
                    $village->up_to_date_percent.'%',
                    $village->due_children,
                    $village->next_session_date ?? 'Not scheduled',
                    'Active',
                ]);
            }

            fclose($output);
        }, 'cbims-my-villages.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
