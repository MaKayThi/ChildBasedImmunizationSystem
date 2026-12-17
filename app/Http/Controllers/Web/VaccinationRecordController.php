<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVaccinationRecordRequest;
use App\Http\Requests\VaccinationRecordFilterRequest;
use App\Models\VaccinationRecord;
use App\Services\VaccinationRecordService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VaccinationRecordController extends Controller
{
    private VaccinationRecordService $vaccinationRecordService;

    public function __construct(VaccinationRecordService $service)
    {
        $this->vaccinationRecordService = $service;

        parent::__construct($service);
    }

    public function createVaccinationRecord(): View
    {
        $this->authorize('create', VaccinationRecord::class);

        $user = request()->user();

        $wardIds = $this->vaccinationRecordService->activeWardIds(
            (int) $user->getKey()
        );

        $formData = $this->vaccinationRecordService
            ->getCreateFormData($wardIds);

        return view('health-workers.vaccination-records.create', [
            'children' => $formData['children'],
            'vaccines' => $formData['vaccines'],
            'sessions' => $formData['sessions'],
            'workerName' => $user->name,
        ]);
    }

    public function storeVaccinationRecord(
        StoreVaccinationRecordRequest $request
    ): RedirectResponse {
        $this->authorize('create', VaccinationRecord::class);

        $user = $request->user();

        $wardIds = $this->vaccinationRecordService->activeWardIds(
            (int) $user->getKey()
        );

        $record = $this->vaccinationRecordService->storeVaccinationRecord(
            $request->validated(),
            (int) $user->getKey(),
            $wardIds
        );

        abort_unless($record, 404);

        return redirect()
            ->route('role.vaccination-records.index')
            ->with('success', 'Vaccination record saved successfully.');
    }

    public function vaccinationRecordsIndex(
        VaccinationRecordFilterRequest $request
    ): View {
        $this->authorize('viewAny', VaccinationRecord::class);

        $user = $request->user();

        $wardIds = $this->vaccinationRecordService->activeWardIds(
            (int) $user->getKey()
        );

        $filters = $request->validated();

        $records = $this->vaccinationRecordService->getRecords(
            $wardIds,
            $filters
        );

        $stats = $this->vaccinationRecordService->getRecordStats(
            $wardIds
        );

        $formData = $this->vaccinationRecordService
            ->getCreateFormData($wardIds);

        $assignedVillages = $this->vaccinationRecordService
            ->getAssignedVillages($wardIds);

        return view('health-workers.vaccination-records.index', [
            'records' => $records,
            'stats' => $stats,
            'assignedVillages' => $assignedVillages,
            'vaccines' => $formData['vaccines'],
            'filters' => $filters,
        ]);
    }

    public function exportVaccinationRecords(
        VaccinationRecordFilterRequest $request
    ): StreamedResponse {
        $this->authorize('viewAny', VaccinationRecord::class);

        $user = $request->user();

        $wardIds = $this->vaccinationRecordService->activeWardIds(
            (int) $user->getKey()
        );

        $rows = $this->vaccinationRecordService->getExportRows(
            $wardIds,
            $request->validated()
        );

        return response()->streamDownload(
            function () use ($rows): void {
                $output = fopen('php://output', 'w');

                fputcsv($output, [
                    'Child ID',
                    'Child Name',
                    'Village',
                    'Vaccine',
                    'Dose Number',
                    'Date Given',
                    'Health Worker',
                    'Verification Status',
                ]);

                foreach ($rows as $row) {
                    fputcsv($output, $row);
                }

                fclose($output);
            },
            'cbims-vaccination-records.csv',
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]
        );
    }
}
