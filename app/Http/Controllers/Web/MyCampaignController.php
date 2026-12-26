<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CampaignActivityRecordingRequest;
use App\Http\Requests\CampaignAssessmentFormRequest;
use App\Models\CampaignAssignment;
use App\Services\CampaignService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

class MyCampaignController extends Controller
{
    private CampaignService $campaignService;

    public function __construct(CampaignService $service)
    {
        $this->campaignService = $service;

        parent::__construct($service);
    }

    public function myCampaignsIndex(Request $request): View
    {
        $this->authorize('viewAny', CampaignAssignment::class);

        return view('health-workers.campaigns.index', [
            'assignments' => $this->campaignService->activeAssignmentsForHealthWorker(
                $request->user()
            ),
        ]);
    }

    public function myCampaignAssignmentShow(
        Request $request,
        string $roleSlug,
        int $assignment
    ): View {
        $assignmentModel = $this->campaignService->findActiveAssignmentForWorker(
            $request->user(),
            $assignment
        );

        abort_unless($assignmentModel, 404);
        $this->authorize('view', $assignmentModel);
        $pageData = $this->campaignService->campaignActivityDataForAssignment(
            $assignment,
            $request->user()
        );
        abort_unless($pageData, 404);
        $assessmentHistory = $this->campaignService->assessmentHistoryForAssignment(
            $assignment,
            $request->user()
        );
        $assessmentInterventions = $this->assessmentInterventionsForCampaign(
            (int) $pageData['campaign']->campaign_id
        );
        $latestAssessment = $assessmentHistory->last();
        $campaignStatus = $pageData['campaign']->status?->key;
        $assessmentEditingAllowed = ! in_array($campaignStatus, ['closed', 'cancelled'], true);

        return view('health-workers.campaigns.show', array_merge($pageData, [
            'assessmentHistory' => $assessmentHistory,
            'assessmentInterventions' => $assessmentInterventions,
            'latestAssessment' => $latestAssessment,
            'canCreateAssessment' => $assessmentInterventions->isNotEmpty()
                && $assessmentHistory->isEmpty()
                && $assessmentEditingAllowed,
            'canEditAssessment' => $assessmentEditingAllowed
                && $latestAssessment?->status?->key === 'draft',
            'canReviseAssessment' => $assessmentEditingAllowed
                && $latestAssessment?->status?->key === 'returned',
        ]));
    }

    public function createCampaignAssessmentPage(
        Request $request,
        string $roleSlug,
        int $assignment
    ): View {
        $assignmentModel = $this->activeAssignmentForWorker($request, $assignment);
        $history = $this->campaignService->assessmentHistoryForAssignment(
            $assignment,
            $request->user()
        );
        $interventions = $this->assessmentInterventionsForCampaign(
            (int) $assignmentModel->campaignWard->campaign_id
        );
        $campaignStatus = $assignmentModel->campaignWard->campaign->status?->key;

        abort_if(
            $history->isNotEmpty()
                || $interventions->isEmpty()
                || in_array($campaignStatus, ['closed', 'cancelled'], true),
            404
        );

        return view('health-workers.campaigns.assessment-form', [
            'assignment' => $assignmentModel,
            'campaign' => $assignmentModel->campaignWard->campaign,
            'assessment' => null,
            'assessmentInterventions' => $interventions,
            'mode' => 'create',
        ]);
    }

    public function editCampaignAssessmentPage(
        Request $request,
        string $roleSlug,
        int $assignment,
        int $assessment
    ): View {
        $assignmentModel = $this->activeAssignmentForWorker($request, $assignment);
        $history = $this->campaignService->assessmentHistoryForAssignment(
            $assignment,
            $request->user()
        );
        $assessmentModel = $history->firstWhere('campaign_assessment_id', $assessment);
        $latestAssessment = $history->last();

        abort_if(
            $assessmentModel === null
                || $latestAssessment === null
                || (int) $latestAssessment->campaign_assessment_id !== $assessment,
            404
        );

        $mode = match ($assessmentModel->status?->key) {
            'draft' => 'edit',
            'returned' => 'revision',
            default => abort(404),
        };
        $interventions = $this->assessmentInterventionsForCampaign(
            (int) $assignmentModel->campaignWard->campaign_id
        );

        return view('health-workers.campaigns.assessment-form', [
            'assignment' => $assignmentModel,
            'campaign' => $assignmentModel->campaignWard->campaign,
            'assessment' => $assessmentModel,
            'assessmentInterventions' => $interventions,
            'mode' => $mode,
        ]);
    }

    public function storeCampaignAssessment(
        CampaignAssessmentFormRequest $assessmentRequest,
        string $roleSlug,
        int $assignment
    ): RedirectResponse {
        $assignmentModel = $this->activeAssignmentForWorker($assessmentRequest, $assignment);
        $history = $this->campaignService->assessmentHistoryForAssignment(
            $assignment,
            $assessmentRequest->user()
        );
        $interventions = $this->assessmentInterventionsForCampaign(
            (int) $assignmentModel->campaignWard->campaign_id
        );

        abort_if($history->isNotEmpty() || $interventions->isEmpty(), 404);
        abort_if(
            in_array(
                $assignmentModel->campaignWard->campaign->status?->key,
                ['closed', 'cancelled'],
                true
            ),
            404
        );

        $validated = $assessmentRequest->validated();
        DB::transaction(function () use ($assignment, $validated, $assessmentRequest): void {
            $assessment = $this->campaignService->createCampaignAssessment(
                $assignment,
                Arr::only($validated, ['assessment_date', 'assessment_method', 'assessment_notes']),
                $assessmentRequest->user()
            );
            $this->campaignService->replaceAssessmentInterventionEstimates(
                (int) $assessment->campaign_assessment_id,
                $this->completedEstimates($validated['estimates']),
                $assessmentRequest->user()
            );

            if ($validated['action'] === 'submit') {
                $this->campaignService->submitCampaignAssessment(
                    (int) $assessment->campaign_assessment_id,
                    $assessmentRequest->user()
                );
            }
        });

        return $this->assessmentRedirect(
            $assignment,
            $validated['action'] === 'submit'
                ? 'Campaign Assessment submitted for Admin review.'
                : 'Campaign Assessment saved as Draft.'
        );
    }

    public function updateCampaignAssessment(
        CampaignAssessmentFormRequest $assessmentRequest,
        string $roleSlug,
        int $assignment,
        int $assessment
    ): RedirectResponse {
        $this->activeAssignmentForWorker($assessmentRequest, $assignment);
        $history = $this->campaignService->assessmentHistoryForAssignment(
            $assignment,
            $assessmentRequest->user()
        );
        $assessmentModel = $history->firstWhere('campaign_assessment_id', $assessment);
        $latestAssessment = $history->last();

        abort_if(
            $assessmentModel === null
                || $latestAssessment === null
                || (int) $latestAssessment->campaign_assessment_id !== $assessment,
            404
        );

        $validated = $assessmentRequest->validated();
        $assessmentData = Arr::only(
            $validated,
            ['assessment_date', 'assessment_method', 'assessment_notes']
        );
        $worker = $assessmentRequest->user();

        DB::transaction(function () use (
            $assessment,
            $assessmentModel,
            $assessmentData,
            $validated,
            $worker
        ): void {
            if ($assessmentModel->status?->key === 'draft') {
                $updatedAssessment = $this->campaignService->updateCampaignAssessment(
                    $assessment,
                    $assessmentData,
                    $worker
                );
            } elseif ($assessmentModel->status?->key === 'returned') {
                $updatedAssessment = $this->campaignService->createCampaignAssessmentRevision(
                    $assessment,
                    $assessmentData,
                    $worker
                );
            } else {
                abort(404);
            }

            $this->campaignService->replaceAssessmentInterventionEstimates(
                (int) $updatedAssessment->campaign_assessment_id,
                $this->completedEstimates($validated['estimates']),
                $worker
            );

            if ($validated['action'] === 'submit') {
                $this->campaignService->submitCampaignAssessment(
                    (int) $updatedAssessment->campaign_assessment_id,
                    $worker
                );
            }
        });

        return $this->assessmentRedirect(
            $assignment,
            $validated['action'] === 'submit'
                ? 'Campaign Assessment submitted for Admin review.'
                : 'Campaign Assessment saved as Draft.'
        );
    }

    public function storeCampaignActivity(
        Request $request,
        string $roleSlug,
        int $assignment,
        CampaignActivityRecordingRequest $recordingRequest
    ): RedirectResponse {
        $assignmentModel = $this->campaignService->findActiveAssignmentForWorker(
            $request->user(),
            $assignment
        );

        abort_unless($assignmentModel, 404);
        $this->authorize('recordActivity', $assignmentModel);
        $activity = $this->campaignService->recordCampaignActivity(
            $assignment,
            $recordingRequest->validated(),
            $request->user()
        );

        if ($recordingRequest->validated('recording_type') === 'individual') {
            $record = $activity->individualRecords->sole();
            $message = 'Participant record saved. Reference: '.$record->participant_ref;
        } else {
            if ($activity->aggregateTallies->count() !== 1) {
                throw new LogicException('The saved Campaign Activity must have exactly one aggregate tally.');
            }

            $message = 'Aggregate quantity recorded successfully.';
        }

        return redirect()
            ->route('role.my-campaigns.show', ['assignment' => $assignment])
            ->with('success', $message);
    }

    private function activeAssignmentForWorker(
        Request $request,
        int $assignment
    ): CampaignAssignment {
        $assignmentModel = $this->campaignService->findActiveAssignmentForWorker(
            $request->user(),
            $assignment
        );

        abort_unless($assignmentModel, 404);
        $this->authorize('view', $assignmentModel);

        return $assignmentModel;
    }

    private function assessmentInterventionsForCampaign(int $campaignId): Collection
    {
        return $this->campaignService
            ->campaignInterventions($campaignId)
            ->filter(
                static fn ($configuration): bool => $configuration->is_active
                    && $configuration->assessment_required
            )
            ->values();
    }

    private function completedEstimates(array $estimates): array
    {
        return collect($estimates)
            ->filter(static fn (array $estimate): bool => isset($estimate['estimated_target_count']))
            ->values()
            ->all();
    }

    private function assessmentRedirect(int $assignment, string $message): RedirectResponse
    {
        return redirect()
            ->route('role.my-campaigns.show', ['assignment' => $assignment])
            ->with('success', $message);
    }
}
