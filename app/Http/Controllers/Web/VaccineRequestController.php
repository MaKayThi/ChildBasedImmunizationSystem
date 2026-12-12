<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\VaccineRequest;
use App\Services\VaccineRequestService;
use Illuminate\Contracts\View\View;
use App\Http\Requests\VaccineRequestManagementRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VaccineRequestController extends Controller
{
    public function __construct(VaccineRequestService $service)
    {
        parent::__construct($service);
    }

    public function requestsIndex(VaccineRequestManagementRequest $request): View
{
     $this->authorize('viewAny', VaccineRequest::class);
    $filters = $request->validated();

    return view(
        'vaccine-requests.index',
        $this->service->requestsForIndex($filters)
    );
}

    public function showRequest(
        string $roleSlug,
        VaccineRequest $vaccineRequest
    ): View {
        $this->authorize('view', $vaccineRequest);
        return view('vaccine-requests.show', [
            'vaccineRequest' => $this->service->findRequest(
                (int) $vaccineRequest->request_id
            ),
        ]);
    }

    public function export(VaccineRequestManagementRequest $request): StreamedResponse
{
    $this->authorize('export', VaccineRequest::class);
         $filters = $request->validated();

        return response()->streamDownload(function () use ($filters): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, [
                'Request ID',
                'Health Worker',
                'Email',
                'Village',
                'Vaccines',
                'Requested Doses',
                'Required Date',
                'Status',
            ]);

            $this->service->requestsForExport($filters)
                ->orderBy('request_id')
                ->chunkById(500, function ($requests) use ($output): void {
                    foreach ($requests as $vaccineRequest) {
                        fputcsv($output, [
                            'REQ-'.str_pad(
                                (string) $vaccineRequest->request_id,
                                5,
                                '0',
                                STR_PAD_LEFT
                            ),
                            $this->csvCell($vaccineRequest->requester?->name),
                            $this->csvCell($vaccineRequest->requester?->email),
                            $this->csvCell($vaccineRequest->village?->name),
                            $this->csvCell(
                                $vaccineRequest->items
                                    ->pluck('vaccine.vaccine_name')
                                    ->filter()
                                    ->join(', ')
                            ),
                            $vaccineRequest->items->sum('requested_quantity'),
                            $vaccineRequest->needed_by_date?->toDateString(),
                            $this->csvCell($this->statusLabel($vaccineRequest)),
                        ]);
                    }
                }, 'request_id', 'request_id');

            fclose($output);
        }, 'vaccine-requests-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function approve(
    VaccineRequestManagementRequest $request,
    string $roleSlug,
    VaccineRequest $vaccineRequest
) {
    $this->authorize('approve', $vaccineRequest);
    $validated = $request->validated();

    $approvedRequest = $this->service->approveRequest(
        (int) $vaccineRequest->request_id,
        $validated['approved_quantities']
    );

    $message = $approvedRequest->status?->key === 'partially_approved'
        ? 'Vaccine request partially approved successfully.'
        : 'Vaccine request approved successfully.';

    return redirect()
        ->route('role.vaccine-requests.show', [
            'roleSlug' => $roleSlug,
            'vaccineRequest' => $vaccineRequest->request_id,
        ])
        ->with('success', $message);
}

    public function reject(
    VaccineRequestManagementRequest $request,
    string $roleSlug,
    VaccineRequest $vaccineRequest
) {
    $this->authorize('reject', $vaccineRequest);
    $validated = $request->validated();

    $this->service->rejectRequest(
        (int) $vaccineRequest->request_id,
        $validated['reason']
    );

    return redirect()
        ->route('role.vaccine-requests.show', [
            'roleSlug' => $roleSlug,
            'vaccineRequest' => $vaccineRequest->request_id,
        ])
        ->with('success', 'Vaccine request rejected successfully.');
}

    public function dispatch(
        string $roleSlug,
        VaccineRequest $vaccineRequest
    ) {
        $this->authorize('dispatch', $vaccineRequest);
        $this->service->dispatchRequest(
            (int) $vaccineRequest->request_id,
            (int) (Auth::user()?->getAuthIdentifier() ?? 0)
        );

        return redirect()
            ->route('role.vaccine-requests.show', [
                'roleSlug' => $roleSlug,
                'vaccineRequest' => $vaccineRequest->request_id,
            ])
            ->with('success', 'Vaccine request dispatched successfully.');
    }

    private function statusLabel(VaccineRequest $vaccineRequest): string
    {
        $status = $vaccineRequest->status;

        return $status?->label
            ?: $status?->value
            ?: ($status?->key ? Str::headline($status->key) : 'Unassigned');
    }

    private function csvCell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^\s*[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
