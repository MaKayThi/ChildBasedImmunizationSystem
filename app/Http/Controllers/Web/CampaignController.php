<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CampaignAssessmentReviewRequest;
use App\Http\Requests\CampaignAssignmentEndRequest;
use App\Http\Requests\CampaignAssignmentRequest;
use App\Http\Requests\CampaignFilterRequest;
use App\Http\Requests\CampaignFormRequest;
use App\Http\Requests\CampaignInterventionConfigurationRequest;
use App\Http\Requests\CampaignWardRequest;
use App\Models\Campaign;
use App\Models\CampaignAssessment;
use App\Models\CampaignAssignment;
use App\Models\CampaignIntervention;
use App\Models\CampaignWard;
use App\Models\HealthWorkerAssignment;
use App\Services\CampaignService;
use App\Services\HealthWorkerAssignmentService;
use App\Services\VillageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;

class CampaignController extends Controller
{
    private CampaignService $campaignService;

    public function __construct(
        CampaignService $service,
        private VillageService $villageService,
        private HealthWorkerAssignmentService $healthWorkerAssignmentService
    ) {
        $this->campaignService = $service;

        parent::__construct($service);
    }

    public function campaignsIndex(CampaignFilterRequest $request): View
    {
        $this->authorize('viewAny', Campaign::class);
        $filters = array_merge([
            'search' => '',
            'campaign_type' => '',
            'disease_id' => '',
        ], $request->validated());
        $campaigns = $this->campaignService->paginateCampaigns($filters);

        return view('campaigns.index', [
            'campaigns' => $campaigns,
            'diseases' => $this->campaignService->diseases(false),
            'filters' => $filters,
            'editableCampaignIds' => $campaigns->getCollection()
                ->filter(fn (Campaign $campaign): bool => $this->campaignService->canUpdateCampaign($campaign))
                ->modelKeys(),
        ]);
    }

    public function createCampaignPage(): View
    {
        $this->authorize('create', Campaign::class);

        return view('campaigns.create', [
            'diseases' => $this->campaignService->diseases(),
        ]);
    }

    public function storeCampaign(CampaignFormRequest $request): RedirectResponse
    {
        $this->authorize('create', Campaign::class);
        $campaign = $this->campaignService->createCampaign(
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('role.campaigns.show', $campaign->getKey())
            ->with('success', 'Campaign created successfully.');
    }

    public function showCampaign(string $roleSlug, string $campaign): View
    {
        $this->authorize('viewAny', Campaign::class);
        $campaign = $this->findCampaignOrFail((int) $campaign);
        $this->authorize('view', $campaign);
        $campaignInterventions = $this->campaignService->campaignInterventions(
            (int) $campaign->campaign_id
        );
        $campaignWards = $this->campaignService->campaignWards(
            (int) $campaign->campaign_id
        );
        $editableCampaignInterventionIds = $campaignInterventions
            ->filter(fn (CampaignIntervention $configuration): bool => $this->campaignService
                ->canChangeCampaignIntervention(
                    $campaign,
                    (int) $configuration->campaign_intervention_id
                ))
            ->map(fn (CampaignIntervention $configuration): int => (int) $configuration->campaign_intervention_id)
            ->values()
            ->all();
        $removableCampaignWardIds = $campaignWards
            ->filter(fn (CampaignWard $campaignWard): bool => $this->campaignService
                ->canRemoveCampaignWard(
                    $campaign,
                    (int) $campaignWard->campaign_ward_id
                ))
            ->map(fn (CampaignWard $campaignWard): int => (int) $campaignWard->campaign_ward_id)
            ->values()
            ->all();
        $assignments = $this->campaignService->assignmentsForCampaign(
            (int) $campaign->campaign_id
        );
        $assessments = $this->campaignService->assessmentsForCampaign(
            (int) $campaign->campaign_id,
            request()->user()
        );
        $assessmentEntries = $assessments->flatMap(
            static function (CampaignAssessment $assessment): array|Collection {
                $campaignWard = $assessment->campaignAssignment->campaignWard;

                if ($assessment->interventionEstimates->isEmpty()) {
                    return [[
                        'campaignWard' => $campaignWard,
                        'interventionId' => 0,
                        'interventionName' => null,
                        'assessment' => $assessment,
                        'estimate' => null,
                        'showReviewActions' => true,
                    ]];
                }

                return $assessment->interventionEstimates->values()->map(
                    static fn ($estimate, int $index): array => [
                        'campaignWard' => $campaignWard,
                        'interventionId' => (int) $estimate->campaign_intervention_id,
                        'interventionName' => $estimate->campaignIntervention?->intervention?->name,
                        'assessment' => $assessment,
                        'estimate' => $estimate,
                        'showReviewActions' => $index === 0,
                    ]
                );
            }
        );
        $assessmentGroups = $assessmentEntries
            ->groupBy(static fn (array $entry): int => (int) $entry['campaignWard']->campaign_ward_id)
            ->map(static fn ($wardEntries): array => [
                'ward' => $wardEntries->first()['campaignWard'],
                'interventions' => $wardEntries->groupBy(
                    static fn (array $entry): int => $entry['interventionId']
                ),
            ]);
        $latestAssessmentIds = $assessments
            ->groupBy('campaign_assignment_id')
            ->map(static fn ($history): int => (int) $history
                ->sortByDesc('revision')
                ->first()
                ->campaign_assessment_id)
            ->values()
            ->all();
        $activeHealthWorkers = $this->healthWorkerAssignmentService
            ->healthWorkers()
            ->where('is_active', true)
            ->values();
        $eligibleHealthWorkerIds = $activeHealthWorkers
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
        $routineWorkerSuggestions = $this->healthWorkerAssignmentService
            ->routineAssignmentsForWards(
                $campaignWards->pluck('ward_id')
                    ->map(static fn ($wardId): int => (int) $wardId)
                    ->all()
            )
            ->filter(fn (HealthWorkerAssignment $assignment): bool => in_array(
                (int) $assignment->health_worker_id,
                $eligibleHealthWorkerIds,
                true
            ))
            ->groupBy('ward_id')
            ->map(fn ($routineAssignments) => $routineAssignments
                ->map(fn (HealthWorkerAssignment $assignment): array => [
                    'health_worker_id' => (int) $assignment->health_worker_id,
                    'name' => $assignment->healthWorker->name,
                ])
                ->values()
                ->all())
            ->all();
        $activeCampaignAssignmentWardIds = $assignments
            ->filter(fn (CampaignAssignment $assignment): bool => $assignment->ended_at === null
                && $assignment->status?->key === 'active')
            ->pluck('campaign_ward_id')
            ->map(static fn ($wardId): int => (int) $wardId)
            ->unique()
            ->values()
            ->all();

        return view('campaigns.show', [
            'campaign' => $campaign,
            'canEdit' => $this->campaignService->canUpdateCampaign($campaign),
            'canConfigure' => $this->campaignService->canConfigureCampaign($campaign),
            'canAddIntervention' => $this->campaignService->canAddCampaignIntervention($campaign),
            'editableCampaignInterventionIds' => $editableCampaignInterventionIds,
            'removableCampaignWardIds' => $removableCampaignWardIds,
            'interventions' => $campaignInterventions,
            'interventionCatalog' => $this->campaignService->interventions(),
            'wards' => $campaignWards,
            'townships' => $this->villageService->townshipsForVillage(),
            'assignments' => $assignments,
            'assessmentGroups' => $assessmentGroups,
            'latestAssessmentIds' => $latestAssessmentIds,
            'activeHealthWorkers' => $activeHealthWorkers,
            'routineWorkerSuggestions' => $routineWorkerSuggestions,
            'activeCampaignAssignmentWardIds' => $activeCampaignAssignmentWardIds,
            'canAssignHealthWorkers' => $this->campaignService
                ->canAssignHealthWorkersToCampaign($campaign),
        ]);
    }

    public function reviewCampaignAssessment(
        string $roleSlug,
        string $campaign,
        string $assessment,
        CampaignAssessmentReviewRequest $request
    ): RedirectResponse {
        $this->authorize('viewAny', Campaign::class);
        $campaignModel = $this->findCampaignOrFail((int) $campaign);
        $this->authorize('update', $campaignModel);
        $campaignAssessment = $this->campaignService
            ->assessmentsForCampaign((int) $campaignModel->campaign_id, $request->user())
            ->firstWhere('campaign_assessment_id', (int) $assessment);

        abort_if($campaignAssessment === null, 404);

        $validated = $request->validated();
        $this->campaignService->reviewCampaignAssessment(
            (int) $campaignAssessment->campaign_assessment_id,
            $validated['decision'],
            $validated['review_notes'] ?? null,
            $request->user()
        );

        $message = $validated['decision'] === 'approved'
            ? 'Campaign Assessment approved.'
            : 'Campaign Assessment returned to the Health Worker.';

        return $this->campaignDetailsRedirect($campaignModel, $message);
    }

    public function storeCampaignIntervention(
        string $roleSlug,
        string $campaign,
        CampaignInterventionConfigurationRequest $request
    ): RedirectResponse {
        $campaignModel = $this->findCampaignOrFail((int) $campaign);
        $this->authorize('update', $campaignModel);
        $this->campaignService->addInterventionToCampaign(
            (int) $campaignModel->campaign_id,
            $request->validated(),
            $request->user()
        );

        return $this->campaignDetailsRedirect($campaignModel, 'Intervention added successfully.');
    }

    public function updateCampaignIntervention(
        string $roleSlug,
        string $campaign,
        string $campaignIntervention,
        CampaignInterventionConfigurationRequest $request
    ): RedirectResponse {
        $campaignModel = $this->findCampaignOrFail((int) $campaign);
        $this->authorize('update', $campaignModel);
        $configuration = $this->findCampaignInterventionForCampaign(
            (int) $campaignModel->campaign_id,
            (int) $campaignIntervention
        );
        $this->campaignService->updateCampaignInterventionConfiguration(
            (int) $configuration->campaign_intervention_id,
            $request->validated(),
            $request->user()
        );

        return $this->campaignDetailsRedirect($campaignModel, 'Intervention configuration updated.');
    }

    public function destroyCampaignIntervention(
        string $roleSlug,
        string $campaign,
        string $campaignIntervention
    ): RedirectResponse {
        $this->authorize('viewAny', Campaign::class);
        $campaignModel = $this->findCampaignOrFail((int) $campaign);
        $this->authorize('update', $campaignModel);
        $configuration = $this->findCampaignInterventionForCampaign(
            (int) $campaignModel->campaign_id,
            (int) $campaignIntervention
        );
        $this->campaignService->removeCampaignIntervention(
            (int) $configuration->campaign_intervention_id,
            request()->user()
        );

        return $this->campaignDetailsRedirect($campaignModel, 'Intervention removed successfully.');
    }

    public function storeCampaignWard(
        string $roleSlug,
        string $campaign,
        CampaignWardRequest $request
    ): RedirectResponse {
        $campaignModel = $this->findCampaignOrFail((int) $campaign);
        $this->authorize('update', $campaignModel);
        $this->campaignService->addWardToCampaign(
            (int) $campaignModel->campaign_id,
            (int) $request->validated('ward_id'),
            $request->user()
        );

        return $this->campaignDetailsRedirect($campaignModel, 'Ward added to the Campaign.');
    }

    public function destroyCampaignWard(
        string $roleSlug,
        string $campaign,
        string $campaignWard
    ): RedirectResponse {
        $this->authorize('viewAny', Campaign::class);
        $campaignModel = $this->findCampaignOrFail((int) $campaign);
        $this->authorize('update', $campaignModel);
        $scope = $this->campaignService->findCampaignWard((int) $campaignWard);

        abort_if(
            $scope === null || (int) $scope->campaign_id !== (int) $campaignModel->campaign_id,
            404
        );

        $this->campaignService->removeCampaignWard(
            (int) $scope->campaign_ward_id,
            request()->user()
        );

        return $this->campaignDetailsRedirect($campaignModel, 'Ward removed from the Campaign.');
    }

    public function storeCampaignAssignment(
        string $roleSlug,
        string $campaign,
        CampaignAssignmentRequest $request
    ): RedirectResponse {
        $campaignModel = $this->findCampaignOrFail((int) $campaign);
        $this->authorize('update', $campaignModel);
        $validated = $request->validated();
        $campaignWardId = (int) $validated['campaign_ward_id'];
        $activeAssignments = $this->campaignService
            ->activeAssignmentsForCampaign((int) $campaignModel->campaign_id)
            ->filter(static fn (CampaignAssignment $assignment): bool => (int) $assignment->campaign_ward_id
                === $campaignWardId);
        $healthWorkerId = (int) $validated['health_worker_id'];

        if ($activeAssignments->isNotEmpty()) {
            $this->campaignService->reassignCampaignWard(
                $campaignWardId,
                $healthWorkerId,
                $request->user(),
                $validated['assigned_at'] ?? null,
                $validated['ending_reason'] ?? null
            );

            return $this->campaignDetailsRedirect(
                $campaignModel,
                'Campaign Health Worker reassigned. Previous assignment history was preserved.'
            );
        }

        $this->campaignService->assignHealthWorkerToCampaignWard(
            $campaignWardId,
            $healthWorkerId,
            $request->user(),
            $validated['assigned_at'] ?? null
        );

        return $this->campaignDetailsRedirect(
            $campaignModel,
            'Health Worker assigned to the Campaign Ward.'
        );
    }

    public function endCampaignHealthWorkerAssignment(
        string $roleSlug,
        string $campaign,
        string $assignment,
        CampaignAssignmentEndRequest $request
    ): RedirectResponse {
        $campaignModel = $this->findCampaignOrFail((int) $campaign);
        $this->authorize('update', $campaignModel);
        $campaignAssignment = $this->campaignService->findCampaignAssignment(
            (int) $assignment
        );

        abort_if(
            $campaignAssignment === null
                || (int) $campaignAssignment->campaignWard?->campaign_id
                    !== (int) $campaignModel->campaign_id,
            404
        );

        $validated = $request->validated();
        $this->campaignService->endCampaignAssignment(
            (int) $campaignAssignment->campaign_assignment_id,
            $request->user(),
            $validated['ended_at'] ?? null,
            $validated['ending_reason'] ?? null
        );

        return $this->campaignDetailsRedirect(
            $campaignModel,
            'Campaign Assignment ended. Its history was preserved.'
        );
    }

    public function editCampaign(string $roleSlug, string $campaign): View
    {
        $this->authorize('viewAny', Campaign::class);
        $campaign = $this->findCampaignOrFail((int) $campaign);
        $this->authorize('update', $campaign);
        abort_unless($this->campaignService->canUpdateCampaign($campaign), 403);

        return view('campaigns.edit', [
            'campaign' => $campaign,
            'diseases' => $this->campaignService->diseases(false),
            'protectedFieldsLocked' => $this->campaignService
                ->campaignHasProtectedHistory((int) $campaign->campaign_id),
        ]);
    }

    public function updateCampaign(
        string $roleSlug,
        string $campaign,
        CampaignFormRequest $request
    ): RedirectResponse {
        $this->authorize('viewAny', Campaign::class);
        $existingCampaign = $this->findCampaignOrFail((int) $campaign);
        $this->authorize('update', $existingCampaign);

        $updatedCampaign = $this->campaignService->updateCampaign(
            (int) $existingCampaign->campaign_id,
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('role.campaigns.show', $updatedCampaign->getKey())
            ->with('success', 'Campaign updated successfully.');
    }

    private function findCampaignOrFail(int $campaignId): Campaign
    {
        $campaign = $this->campaignService->findCampaign($campaignId);

        abort_if($campaign === null, 404);

        return $campaign;
    }

    private function findCampaignInterventionForCampaign(
        int $campaignId,
        int $campaignInterventionId
    ): CampaignIntervention {
        $configuration = $this->campaignService->campaignInterventions($campaignId)
            ->firstWhere('campaign_intervention_id', $campaignInterventionId);

        abort_if($configuration === null, 404);

        return $configuration;
    }

    private function campaignDetailsRedirect(Campaign $campaign, string $message): RedirectResponse
    {
        return redirect()
            ->route('role.campaigns.show', $campaign->getKey())
            ->with('success', $message);
    }
}
