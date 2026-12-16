<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\EligibleMyVaccinationSessionChildrenRequest;
use App\Http\Requests\MyVaccinationSessionFilterRequest;
use App\Http\Requests\MyVaccinationSessionRequest;
use App\Http\Requests\RecordVaccinationSessionAttendanceRequest;
use App\Models\VaccinationSession;
use App\Services\MyVaccinationSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MyVaccinationSessionController extends Controller
{
    private MyVaccinationSessionService $sessionService;

    public function __construct(MyVaccinationSessionService $service)
    {
        $this->sessionService = $service;
        parent::__construct($service);
    }

    public function myVaccinationSessionsIndex(MyVaccinationSessionFilterRequest $request): View
    {
        $this->authorize('viewAny', VaccinationSession::class);

        $filters = $request->validated();
        $data = $this->sessionService->getIndexData(
            $request->user(),
            $filters
        );

        return view('health-workers.vaccination-sessions.index', [
            'sessions' => $data['sessions'],
            'villages' => $data['villages'],
            'filters' => $filters + [
                'search' => '',
                'village_id' => '',
                'status' => '',
                'date_from' => '',
                'date_to' => '',
            ],
            'statuses' => $data['statuses'],
            'stats' => $data['stats'],
        ]);
    }

    public function createMyVaccinationSession(MyVaccinationSessionFilterRequest $request): View
    {
        $this->authorize('create', VaccinationSession::class);

        $data = $this->sessionService->getCreateData($request->user());

        return view('health-workers.vaccination-sessions.form', [
            'session' => null,
            'villages' => $data['villages'],
            'vaccines' => $data['vaccines'],
            'milestoneAges' => $data['milestoneAges'],
            'statuses' => $data['statuses'],
        ]);
    }

    public function eligibleChildren(
        EligibleMyVaccinationSessionChildrenRequest $request
    ): JsonResponse {
        $this->authorize('viewAny', VaccinationSession::class);

        $validated = $request->validated();
        $session = null;

        if (! empty($validated['session_id'])) {
            $session = $this->sessionService->findSession(
                (int) $validated['session_id']
            );

            abort_unless($session, 404);
            abort_unless(
                $this->sessionService->canEditSession(
                    $session,
                    $request->user()
                ),
                404
            );
        }

        $children = $this->sessionService->getEligibleChildren(
            $request->user(),
            isset($validated['village_id']) ? (int) $validated['village_id'] : null,
            $validated['vaccine_ids'] ?? [],
            $validated['session_type'],
            $validated['milestone_age_months'] ?? null,
            $validated['session_date'],
            $session
        );

        return response()->json($children);
    }

    public function storeMyVaccinationSession(MyVaccinationSessionRequest $request): RedirectResponse
    {
        $this->authorize('create', VaccinationSession::class);

        $session = $this->sessionService->createSession(
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('role.my-vaccination-sessions.show', ['session' => $session])
            ->with('success', 'Vaccination session created successfully.');
    }

    public function myVaccinationSessionShow(
        string $roleSlug,
        VaccinationSession $session,
        MyVaccinationSessionFilterRequest $request
    ): View {
        $this->authorize('view', $session);

        $session = $this->sessionService->getSessionForView(
            $session,
            $request->user()
        );

        abort_unless($session, 404);

        return view('health-workers.vaccination-sessions.show', compact('session'));
    }

    public function editMyVaccinationSession(
        string $roleSlug,
        VaccinationSession $session,
        MyVaccinationSessionFilterRequest $request
    ): View {
        $this->authorize('update', $session);

        $session = $this->sessionService->getSessionForEdit(
            $session,
            $request->user()
        );

        abort_unless($session, 404);

        $data = $this->sessionService->getCreateData($request->user());

        return view('health-workers.vaccination-sessions.form', [
            'session' => $session,
            'villages' => $data['villages'],
            'vaccines' => $data['vaccines'],
            'milestoneAges' => $data['milestoneAges'],
            'statuses' => $data['statuses'],
        ]);
    }

    public function updateMyVaccinationSession(
        string $roleSlug,
        VaccinationSession $session,
        MyVaccinationSessionRequest $request
    ): RedirectResponse {
        $this->authorize('update', $session);

        $session = $this->sessionService->updateSession(
            $session,
            $request->validated(),
            $request->user()
        );

        abort_unless($session, 404);

        return redirect()
            ->route('role.my-vaccination-sessions.show', ['session' => $session])
            ->with('success', 'Vaccination session updated successfully.');
    }

    public function recordAttendance(
        string $roleSlug,
        VaccinationSession $session,
        RecordVaccinationSessionAttendanceRequest $request
    ): RedirectResponse {
        $this->authorize('update', $session);

        $this->sessionService->recordAttendance(
            $session,
            $request->validated('attendance', []),
            $request->user()
        );

        return redirect()
            ->route('role.my-vaccination-sessions.show', ['session' => $session])
            ->with('success', 'Session attendance recorded successfully.');
    }

    public function export(
        MyVaccinationSessionFilterRequest $request
    ): StreamedResponse {
        $this->authorize('viewAny', VaccinationSession::class);

        $rows = $this->sessionService->getExportRows(
            $request->user(),
            $request->validated()
        );

        return response()->streamDownload(
            function () use ($rows): void {
                $output = fopen('php://output', 'w');
                fputcsv($output, [
                    'Session ID',
                    'Village',
                    'Date',
                    'Start Time',
                    'Location',
                    'Vaccines',
                    'Eligible Children',
                    'Parents Notified',
                    'Status',
                ]);

                foreach ($rows as $row) {
                    fputcsv($output, $row);
                }

                fclose($output);
            },
            'my-vaccination-sessions.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }
}
