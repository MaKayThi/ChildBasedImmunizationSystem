<?php

namespace App\Http\Controllers\Web;

use App\Models\HealthWorkerAssignment;
use App\Http\Controllers\Controller;
use App\Http\Requests\HealthWorkerAssignmentRequest;
use App\Models\User;
use App\Services\HealthWorkerAssignmentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HealthWorkerAssignmentController extends Controller
{
    protected HealthWorkerAssignmentService $assignmentService;

    public function __construct(HealthWorkerAssignmentService $assignmentService)
    {
        parent::__construct($assignmentService);

        $this->assignmentService = $assignmentService;
    }

    public function healthWorkersIndex(HealthWorkerAssignmentRequest $request): View
{
    $this->authorize('viewAny', HealthWorkerAssignment::class);

    $filters = $request->validated();

        return view('health-workers.index', [
            'workers' => $this->assignmentService->paginateWorkers($filters),
            'stats' => $this->assignmentService->summary(),
            'villages' => $this->assignmentService->assignedVillages(),
            'filters' => $filters,
            'healthWorkerRoleExists' => $this->assignmentService->hasHealthWorkerRole(),
        ]);
    }

    public function create(HealthWorkerAssignmentRequest $request): View
{
    $this->authorize('create', HealthWorkerAssignment::class);

    $filters = $request->validated();

        return view('health-workers.create', [
            'workers' => $this->assignmentService->healthWorkers()
                ->where('is_active', true),
            'townships' => $this->assignmentService->townships(),
            'healthWorkerRoleExists' => $this->assignmentService->hasHealthWorkerRole(),
            'selectedWorkerId' => $filters['health_worker_id'] ?? null,
        ]);
    }

    public function storeAssignment(HealthWorkerAssignmentRequest $request): RedirectResponse
    {
        $this->authorize('assign', HealthWorkerAssignment::class);

        $this->assignmentService->assign(
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('role.health-workers.index')
            ->with('success', 'Health worker assigned to the village.');
    }

    public function showHealthWorker(string $roleSlug, User $user): View
    {
        $this->authorize('viewWorker', [HealthWorkerAssignment::class, $user]);

        $worker = $this->assignmentService->findHealthWorkerOrFail(
            $user->getKey()
        );

        return view('health-workers.show', ['worker' => $worker]);
    }

    public function updateStatus(HealthWorkerAssignmentRequest $request, string $roleSlug, User $user): RedirectResponse
    {
        $this->authorize('updateStatus', [HealthWorkerAssignment::class, $user]);

        $worker = $this->assignmentService->setHealthWorkerActive(
            $user->getKey(),
            (bool) $request->validated('is_active')
        );

        return redirect()
            ->route('role.health-workers.show', $worker)
            ->with('success', 'Health worker account '.($worker->is_active ? 'activated.' : 'deactivated.'));
    }

    public function export(HealthWorkerAssignmentRequest $request): StreamedResponse
{
    $this->authorize('export', HealthWorkerAssignment::class);
    $filters = $request->validated();

        $workers = $this->assignmentService->workersForExport($filters);

        return response()->streamDownload(function () use ($workers): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, [
                'Worker ID',
                'Name',
                'Phone',
                'Assigned Villages',
                'Status',
                'Joined Date',
            ]);

            foreach ($workers as $worker) {
                fputcsv($output, [
                    'HW-'.str_pad((string) $worker->id, 6, '0', STR_PAD_LEFT),
                    $worker->name,
                    $worker->phone,
                    $worker->activeHealthWorkerAssignments
                        ->pluck('ward.name')
                        ->filter()
                        ->implode(', ') ?: 'No assigned village',
                    $worker->is_active ? 'Active' : 'Inactive',
                    $worker->created_at?->toDateString(),
                ]);
            }

            fclose($output);
        }, 'cbims-health-workers.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
