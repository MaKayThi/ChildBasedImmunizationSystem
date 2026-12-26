<?php

namespace App\Contracts;

use App\Models\Campaign;
use App\Models\CampaignActivity;
use App\Models\CampaignAggregateTally;
use App\Models\CampaignAssessment;
use App\Models\CampaignAssessmentIntervention;
use App\Models\CampaignAssessmentWaiver;
use App\Models\CampaignAssignment;
use App\Models\CampaignIndividualRecord;
use App\Models\CampaignIntervention;
use App\Models\CampaignPlanApproval;
use App\Models\CampaignResource;
use App\Models\CampaignResourceAllocation;
use App\Models\CampaignTarget;
use App\Models\CampaignWard;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface CampaignInterface extends BaseInterface
{
    public function paginateCampaigns(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function findCampaign(int $campaignId): ?Campaign;

    public function createCampaign(array $data): Campaign;

    public function updateCampaign(int $campaignId, array $data): Campaign;

    public function campaignLifecycle(int $campaignId): ?Campaign;

    public function campaignCodeExists(string $campaignCode, ?int $exceptCampaignId = null): bool;

    public function activeDiseaseExists(int $diseaseId): bool;

    public function activeInterventionExists(int $interventionId): bool;

    public function campaignStatusId(string $statusKey): ?int;

    public function lockCampaign(int $campaignId): Campaign;

    public function campaignHasProtectedHistory(int $campaignId): bool;

    public function campaignHasApprovedPlan(int $campaignId): bool;

    public function diseases(bool $activeOnly = true): Collection;

    public function interventions(bool $activeOnly = true): Collection;

    public function campaignInterventions(int $campaignId): Collection;

    public function campaignInterventionExists(int $campaignId, int $interventionId): bool;

    public function findCampaignIntervention(int $campaignInterventionId): ?CampaignIntervention;

    public function lockCampaignIntervention(int $campaignInterventionId): CampaignIntervention;

    public function campaignInterventionHasHistory(int $campaignInterventionId): bool;

    public function requiredAssessmentCampaignInterventionIds(int $campaignId): array;

    public function createCampaignIntervention(array $data): CampaignIntervention;

    public function updateCampaignIntervention(int $campaignInterventionId, array $data): CampaignIntervention;

    public function deleteCampaignIntervention(int $campaignInterventionId): bool;

    public function campaignWards(int $campaignId): Collection;

    public function campaignWardExists(int $campaignId, int $wardId): bool;

    public function wardExists(int $wardId): bool;

    public function findCampaignWard(int $campaignWardId): ?CampaignWard;

    public function lockCampaignWard(int $campaignWardId): CampaignWard;

    public function campaignWardHasHistory(int $campaignWardId): bool;

    public function createCampaignWard(int $campaignId, int $wardId): CampaignWard;

    public function deleteCampaignWard(int $campaignWardId): bool;

    public function campaignResources(bool $activeOnly = true): Collection;

    public function assignmentsForCampaign(int $campaignId): Collection;

    public function activeAssignmentsForCampaign(int $campaignId): Collection;

    public function activeAssignmentsForHealthWorker(int $healthWorkerId): Collection;

    public function assignmentHistoryForWard(int $campaignId, int $wardId): Collection;

    public function findCampaignAssignment(int $assignmentId): ?CampaignAssignment;

    public function findActiveAssignmentForWorker(int $assignmentId, int $healthWorkerId): ?CampaignAssignment;

    public function isActiveHealthWorker(int $healthWorkerId): bool;

    public function activeAssignmentsForWard(int $campaignWardId, bool $lock = false): Collection;

    public function assignmentPeriodOverlaps(
        int $campaignWardId,
        int $healthWorkerId,
        string $assignedAt,
        array $exceptAssignmentIds = []
    ): bool;

    public function nextAssignmentVersion(int $campaignWardId, int $healthWorkerId): int;

    public function lockCampaignAssignment(int $assignmentId): CampaignAssignment;

    public function createCampaignAssignment(array $data): CampaignAssignment;

    public function updateCampaignAssignment(int $assignmentId, array $data): CampaignAssignment;

    public function assessmentsForCampaign(int $campaignId): Collection;

    public function assessmentHistoryForAssignment(int $assignmentId): Collection;

    public function assessmentInterventionEstimates(int $assessmentId): Collection;

    public function assessmentWaiverHistory(int $campaignWardId, int $campaignInterventionId): Collection;

    public function findCampaignAssessment(int $assessmentId): ?CampaignAssessment;

    public function lockCampaignAssessment(int $assessmentId): CampaignAssessment;

    public function lockLatestAssessmentForAssignment(int $assignmentId): ?CampaignAssessment;

    public function createCampaignAssessment(array $data): CampaignAssessment;

    public function updateCampaignAssessment(int $assessmentId, array $data): CampaignAssessment;

    public function findCampaignAssessmentIntervention(
        int $assessmentInterventionId
    ): ?CampaignAssessmentIntervention;

    public function createCampaignAssessmentIntervention(
        array $data
    ): CampaignAssessmentIntervention;

    public function deleteAssessmentInterventionEstimates(int $assessmentId): int;

    public function isLatestAssessmentRevision(CampaignAssessment $assessment): bool;

    public function lockLatestAssessmentWaiver(
        int $campaignWardId,
        int $campaignInterventionId
    ): ?CampaignAssessmentWaiver;

    public function findCampaignAssessmentWaiver(int $waiverId): ?CampaignAssessmentWaiver;

    public function lockCampaignAssessmentWaiver(int $waiverId): CampaignAssessmentWaiver;

    public function createCampaignAssessmentWaiver(array $data): CampaignAssessmentWaiver;

    public function lockLatestPlanForCampaign(int $campaignId): ?CampaignPlanApproval;

    public function findCampaignPlanApproval(int $planApprovalId): ?CampaignPlanApproval;

    public function lockCampaignPlanApproval(int $planApprovalId): CampaignPlanApproval;

    public function nextCampaignPlanVersion(int $campaignId): int;

    public function createCampaignPlanApproval(array $data): CampaignPlanApproval;

    public function updateCampaignPlanApproval(
        int $planApprovalId,
        array $data
    ): CampaignPlanApproval;

    public function findCampaignTarget(int $targetId): ?CampaignTarget;

    public function lockCampaignTarget(int $targetId): CampaignTarget;

    public function createCampaignTarget(array $data): CampaignTarget;

    public function updateCampaignTarget(int $targetId, array $data): CampaignTarget;

    public function deleteCampaignTarget(int $targetId): bool;

    public function lockCampaignResource(int $resourceId): CampaignResource;

    public function effectiveCampaignTarget(
        int $campaignWardId,
        int $campaignInterventionId
    ): ?CampaignTarget;

    public function findCampaignResourceAllocation(int $allocationId): ?CampaignResourceAllocation;

    public function lockCampaignResourceAllocation(int $allocationId): CampaignResourceAllocation;

    public function latestCampaignResourceAllocationForScope(
        int $campaignWardId,
        int $campaignInterventionId,
        int $resourceId,
        bool $lock = false
    ): ?CampaignResourceAllocation;

    public function nextCampaignResourceAllocationVersion(
        int $campaignWardId,
        int $campaignInterventionId,
        int $resourceId
    ): int;

    public function createCampaignResourceAllocation(array $data): CampaignResourceAllocation;

    public function updateCampaignResourceAllocation(
        int $allocationId,
        array $data
    ): CampaignResourceAllocation;

    public function effectiveCampaignResourceAllocationForScope(
        int $campaignWardId,
        int $campaignInterventionId,
        int $resourceId
    ): ?CampaignResourceAllocation;

    public function campaignResourceAllocationSeriesCancelled(
        int $campaignWardId,
        int $campaignInterventionId,
        int $resourceId
    ): bool;

    public function totalDispatchedQuantityForCampaignResourceAllocationSeries(
        int $campaignWardId,
        int $campaignInterventionId,
        int $resourceId
    ): int;

    public function planApprovals(int $campaignId): Collection;

    public function targetsForPlanVersion(int $planApprovalId): Collection;

    public function effectiveApprovedPlan(int $campaignId): ?CampaignPlanApproval;

    public function activitiesForCampaign(int $campaignId, array $filters = []): Collection;

    public function createCampaignActivity(array $data): CampaignActivity;

    public function createCampaignIndividualRecord(array $data): CampaignIndividualRecord;

    public function createCampaignAggregateTally(array $data): CampaignAggregateTally;

    public function individualRecordsForActivity(int $activityId): Collection;

    public function aggregateTalliesForActivity(int $activityId): Collection;

    public function participantReferencesForCampaign(int $campaignId): array;

    public function participantReferenceExistsInCampaign(int $campaignId, string $participantReference): bool;

    public function reportsForAssignment(int $assignmentId): Collection;

    public function reportRevisions(int $reportId): Collection;

    public function resourceAllocationsForCampaign(int $campaignId): Collection;

    public function allocationVersions(int $allocationId): Collection;

    public function resourceMovementsForAllocation(int $allocationId): Collection;

    public function resourceMovementHistoryForAllocation(int $allocationId): Collection;
}
