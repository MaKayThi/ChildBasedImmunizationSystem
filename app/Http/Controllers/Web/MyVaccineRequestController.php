<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\MyVaccineRequestFilterRequest;
use App\Http\Requests\MyVaccineStockFilterRequest;
use App\Http\Requests\ReceiveMyVaccineRequestRequest;
use App\Http\Requests\StoreMyVaccineRequestRequest;
use App\Models\VaccineRequest;
use App\Services\MyVaccineRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MyVaccineRequestController extends Controller
{
    private MyVaccineRequestService $myVaccineRequestService;

    public function __construct(MyVaccineRequestService $service)
    {
        $this->myVaccineRequestService = $service;
        parent::__construct($service);
    }

    public function myVaccineRequestsIndex(
        MyVaccineRequestFilterRequest $request
    ): View {
        $this->authorize('my-vaccine-request.viewAny');

        $filters = $request->validated();
        $data = $this->myVaccineRequestService->indexData(
            $request->user(),
            $filters
        );

        return view('health-workers.vaccine-requests.index', [
            'requests' => $data['requests'],
            'filters' => $filters + [
                'search' => '',
                'village_id' => '',
                'status' => '',
                'date_from' => '',
                'date_to' => '',
            ],
            'villages' => $data['villages'],
            'statusOptions' => MyVaccineRequestService::STATUSES,
            'stats' => $data['stats'],
        ]);
    }

    public function myVaccineStock(
        MyVaccineStockFilterRequest $request
    ): View {
        $this->authorize('my-vaccine-request.viewAny');
        $data = $this->myVaccineRequestService->stockData(
            $request->user(),
            $request->validated()
        );

        return view('health-workers.vaccine-stock.index', $data);
    }

    public function createMyVaccineRequest(
        MyVaccineRequestFilterRequest $request
    ): View {
        $this->authorize('my-vaccine-request.create');

        $sessionId = $request->validated('session_id');
        $data = $this->myVaccineRequestService->createData(
            $request->user(),
            $sessionId === null
                ? null
                : (ctype_digit($sessionId) ? (int) $sessionId : 0)
        );

        return view('health-workers.vaccine-requests.create', $data);
    }

    public function storeMyVaccineRequest(
        StoreMyVaccineRequestRequest $request
    ): RedirectResponse {
        $this->authorize('my-vaccine-request.create');

        $vaccineRequest = $this->myVaccineRequestService->createRequest(
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('role.my-vaccine-requests.show', [
                'vaccineRequest' => $vaccineRequest,
            ])
            ->with('success', 'Vaccine request submitted successfully.');
    }

    public function myVaccineRequestShow(
        string $roleSlug,
        int $vaccineRequest,
        MyVaccineRequestFilterRequest $request
    ): View {
        $vaccineRequest = $this->myVaccineRequestService
            ->findRequest($vaccineRequest);
        $this->authorize('my-vaccine-request.view', $vaccineRequest);

        return view(
            'health-workers.vaccine-requests.show',
            compact('vaccineRequest')
        );
    }

    public function receiveMyVaccineRequest(
        string $roleSlug,
        int $vaccineRequest,
        ReceiveMyVaccineRequestRequest $request
    ): RedirectResponse {
        $vaccineRequest = $this->myVaccineRequestService
            ->findRequest($vaccineRequest);
        $this->authorize('my-vaccine-request.receive', $vaccineRequest);

        $vaccineRequest = $this->myVaccineRequestService->receiveRequest(
            (int) $vaccineRequest->request_id,
            $request->validated('received_quantities'),
            $request->user()
        );

        return redirect()
            ->route('role.my-vaccine-requests.show', [
                'vaccineRequest' => $vaccineRequest,
            ])
            ->with('success', 'Vaccine request receipt confirmed.');
    }

    public function exportMyVaccineRequests(
        MyVaccineRequestFilterRequest $request
    ): StreamedResponse {
        $this->authorize('my-vaccine-request.export');

        $rows = $this->myVaccineRequestService->exportRows(
            $request->user(),
            $request->validated()
        );

        return response()->streamDownload(
            function () use ($rows): void {
                $output = fopen('php://output', 'w');
                fputcsv($output, [
                    'Request ID',
                    'Date',
                    'Village',
                    'Vaccine Types',
                    'Requested Quantities',
                    'Approved Quantities',
                    'Status',
                ]);

                foreach ($rows as $row) {
                    fputcsv($output, $row);
                }

                fclose($output);
            },
            'my-vaccine-requests.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }
}
