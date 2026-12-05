<?php

namespace App\Http\Controllers\Web;

use App\Http\Requests\HealthWorkerAssignmentRequest;
use App\Models\User;
use App\Services\HealthWorkerAssignmentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HealthWorkerAssignmentController extends Controller
{
    public function __construct(private HealthWorkerAssignmentService $assignmentService) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'ward_id' => ['nullable', 'integer', 'exists:wards,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        return view('health-workers.index', [
            'workers' => $this->assignmentService->paginateWorkers($filters),
            'stats' => $this->assignmentService->summary(),
            'villages' => $this->assignmentService->assignedVillages(),
            'filters' => $filters,
            'healthWorkerRoleExists' => $this->assignmentService->hasHealthWorkerRole(),
        ]);
    }

    public function create(Request $request): View
    {
        $filters = $request->validate([
            'health_worker_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        return view('health-workers.create', [
            'workers' => $this->assignmentService->healthWorkers()->where('is_active', true),
            'townships' => $this->assignmentService->townships(),
            'healthWorkerRoleExists' => $this->assignmentService->hasHealthWorkerRole(),
            'selectedWorkerId' => $filters['health_worker_id'] ?? null,
        ]);
    }

    public function store(HealthWorkerAssignmentRequest $request): RedirectResponse
    {
        $this->assignmentService->assign(
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('role.health-workers.index')
            ->with('success', 'Health worker assigned to the village.');
    }

    public function show(string $roleSlug, User $user): View
    {
        $worker = $this->assignmentService->findHealthWorkerOrFail($user->getKey());

        return view('health-workers.show', ['worker' => $worker]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'ward_id' => ['nullable', 'integer', 'exists:wards,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $workers = $this->assignmentService->workersForExport($filters);

        return response()->streamDownload(function () use ($workers): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Worker ID', 'Name', 'Phone', 'Assigned Villages', 'Status', 'Joined Date']);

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
        }, 'cbims-health-workers.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
