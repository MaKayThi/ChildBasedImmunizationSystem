<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\MyImmunizationMonitoringFilterRequest;
use App\Http\Requests\UpdateMyImmunizationScheduleRequest;
use App\Models\VaccinationSchedule;
use App\Services\MyImmunizationMonitoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MyImmunizationScheduleController extends Controller
{
    private MyImmunizationMonitoringService $monitoringService;

    public function __construct(MyImmunizationMonitoringService $service)
    {
        $this->monitoringService = $service;
        parent::__construct($service);
    }

    public function myImmunizationMonitoringIndex(
        MyImmunizationMonitoringFilterRequest $request
    ): View {
        $this->authorize('viewAny', VaccinationSchedule::class);

        return view(
            'health-workers.immunization-monitoring.index',
            $this->monitoringService->indexData(
                $request->user(),
                $this->filters($request)
            )
        );
    }

    public function exportMyImmunizationMonitoring(
        MyImmunizationMonitoringFilterRequest $request
    ): StreamedResponse {
        $this->authorize('export', VaccinationSchedule::class);
        $rows = $this->monitoringService->exportRows(
            $request->user(),
            $this->filters($request)
        );

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, [
                'Schedule ID',
                'Child ID',
                'Child Name',
                'Village',
                'Vaccine',
                'Dose',
                'Due Date',
                'Status',
                'Last Record',
            ]);

            foreach ($rows as $row) {
                fputcsv($output, $row);
            }

            fclose($output);
        }, 'immunization-schedules.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function editMyImmunizationSchedule(
        string $roleSlug,
        int $schedule,
        MyImmunizationMonitoringFilterRequest $request
    ): View {
        $schedule = $this->monitoringService->findScheduleForEdit(
            $schedule,
            $request->user()
        );
        abort_unless($schedule, 404);
        $this->authorize('update', $schedule);

        return view('health-workers.immunization-monitoring.form', compact('schedule'));
    }

    public function updateMyImmunizationSchedule(
        string $roleSlug,
        int $schedule,
        UpdateMyImmunizationScheduleRequest $request
    ): RedirectResponse {
        $currentSchedule = $this->monitoringService->findScheduleForEdit(
            $schedule,
            $request->user()
        );
        abort_unless($currentSchedule, 404);
        $this->authorize('update', $currentSchedule);

        abort_unless(
            $this->monitoringService->updateSchedule(
                $schedule,
                $request->validated(),
                $request->user()
            ),
            404
        );

        return redirect()
            ->route('role.my-immunization-monitoring.index')
            ->with('success', 'Vaccination schedule updated successfully.');
    }

    private function filters(MyImmunizationMonitoringFilterRequest $request): array
    {
        return $request->validated();
    }
}
