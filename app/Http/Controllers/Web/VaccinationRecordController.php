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

        $this->vaccinationRecordService->storeVaccinationRecord(
            $request->validated(),
            (int) $user->getKey(),
            $wardIds
        );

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

        $records = $this->vaccinationRecordService->getExportRecords(
            $wardIds,
            $request->validated()
        );

        return response()->streamDownload(
            function () use ($records): void {
                $output = fopen('php://output', 'w');

                fputcsv($output, [
                    'Child ID',
                    'Child Name',
                    'Village',
                    'Vaccine',
                    'Dose Number',
                    'Date Given',
                    'Health Worker',
                    'Status',
                ]);

                foreach ($records as $record) {
                    $guardian = $record->child?->guardian;

                    $village = $guardian?->ward;

                    if ($guardian && $guardian->ward_id === null) {
                        $village = $guardian->user?->userAddresses
                            ?->first()?->ward;
                    }

                    fputcsv($output, [
                        $record->child_id,
                        $record->child?->full_name ?? '',
                        $village?->name ?? '',
                        $record->vaccine?->vaccine_name ?? '',
                        $record->dose_number,
                        $record->administered_at?->format('Y-m-d') ?? '',
                        $record->administeredBy?->name ?? '',
                        $record->verified_by_user_id
                            ? 'Verified'
                            : 'Recorded',
                    ]);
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
