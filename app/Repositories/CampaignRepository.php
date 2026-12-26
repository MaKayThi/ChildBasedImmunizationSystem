<?php

namespace App\Repositories;

use App\Contracts\CampaignInterface;
use App\Models\Campaign;
use App\Models\CampaignActivity;
use App\Models\CampaignAggregateTally;
use App\Models\CampaignAssessment;
use App\Models\CampaignAssessmentIntervention;
use App\Models\CampaignAssessmentWaiver;
use App\Models\CampaignAssignment;
use App\Models\CampaignIndividualRecord;
use App\Models\CampaignIntervention as CampaignInterventionModel;
use App\Models\CampaignPlanApproval;
use App\Models\CampaignReport;
use App\Models\CampaignResource as CampaignResourceModel;
use App\Models\CampaignResourceAllocation;
use App\Models\CampaignResourceMovement;
use App\Models\CampaignTarget;
use App\Models\CampaignWard as CampaignWardModel;
use App\Models\Disease;
use App\Models\Intervention;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class CampaignRepository extends BaseRepository implements CampaignInterface
{
    public function __construct()
    {
        parent::__construct('Campaign');
    }

    public function paginateCampaigns(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->campaignQuery();

        if (! empty($filters['status'])) {
            $query->whereHas('status', fn (Builder $status): Builder => $status
                ->where('key', $filters['status'])
                ->whereHas('category', fn (Builder $category): Builder => $category
                    ->where('key', 'status')));
        }

        if (! empty($filters['campaign_type'])) {
            $query->where('campaign_type', $filters['campaign_type']);
        }

        if (! empty($filters['disease_id'])) {
            $query->where('disease_id', $filters['disease_id']);
        }

        if (! empty($filters['ward_id'])) {
            $query->whereHas('campaignWards', fn (Builder $wards): Builder => $wards
                ->where('ward_id', $filters['ward_id']));
        }

        if (! empty($filters['intervention_id'])) {
            $query->whereHas(
                'campaignInterventions',
                fn (Builder $interventions): Builder => $interventions
                    ->where('intervention_id', $filters['intervention_id'])
            );
        }

        if (! empty($filters['starts_from'])) {
            $query->whereDate('starts_on', '>=', $filters['starts_from']);
        }

        if (! empty($filters['ends_by'])) {
            $query->whereDate('ends_on', '<=', $filters['ends_by']);
        }

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(fn (Builder $campaigns): Builder => $campaigns
                ->where('name', 'like', "%{$search}%")
                ->orWhere('campaign_code', 'like', "%{$search}%"));
        }

        return $query
            ->orderByDesc('starts_on')
            ->orderByDesc('campaign_id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findCampaign(int $campaignId): ?Campaign
    {
        return $this->campaignQuery()->find($campaignId);
    }

    public function createCampaign(array $data): Campaign
    {
        return Campaign::query()->create($data);
    }

    public function updateCampaign(int $campaignId, array $data): Campaign
    {
        $campaign = Campaign::query()->findOrFail($campaignId);
        $campaign->update($data);

        return $campaign->refresh();
    }

    public function campaignLifecycle(int $campaignId): ?Campaign
    {
        return $this->campaignQuery()->find($campaignId);
    }

    public function campaignCodeExists(string $campaignCode, ?int $exceptCampaignId = null): bool
    {
        $query = Campaign::query()->where('campaign_code', $campaignCode);

        if ($exceptCampaignId !== null) {
            $query->where('campaign_id', '<>', $exceptCampaignId);
        }

        return $query->exists();
    }

    public function activeDiseaseExists(int $diseaseId): bool
    {
        return Disease::query()
            ->whereKey($diseaseId)
            ->where('is_active', true)
            ->exists();
    }

    public function activeInterventionExists(int $interventionId): bool
    {
        return Intervention::query()
            ->whereKey($interventionId)
            ->where('is_active', true)
            ->exists();
    }

    public function campaignStatusId(string $statusKey): ?int
    {
        return MasterDataItem::query()
            ->where('key', $statusKey)
            ->whereHas('category', fn (Builder $category): Builder => $category
                ->where('key', 'status'))
            ->value('id');
    }

    public function lockCampaign(int $campaignId): Campaign
    {
        return Campaign::query()
            ->with('status.category')
            ->lockForUpdate()
            ->findOrFail($campaignId);
    }

    public function campaignHasProtectedHistory(int $campaignId): bool
    {
        return CampaignAssignment::query()
            ->whereHas('campaignWard', fn (Builder $wards): Builder => $wards
                ->where('campaign_id', $campaignId))
            ->exists()
            || CampaignPlanApproval::query()->where('campaign_id', $campaignId)->exists()
            || CampaignResourceAllocation::query()
                ->whereHas('campaignWard', fn (Builder $wards): Builder => $wards
                    ->where('campaign_id', $campaignId))
                ->exists();
    }

    public function campaignHasApprovedPlan(int $campaignId): bool
    {
        return CampaignPlanApproval::query()
            ->where('campaign_id', $campaignId)
            ->whereHas('status', fn (Builder $status): Builder => $status
                ->where('key', 'approved')
                ->whereHas('category', fn (Builder $category): Builder => $category
                    ->where('key', 'status')))
            ->exists();
    }

    public function diseases(bool $activeOnly = true): Collection
    {
        $query = $this->configuredQuery(Disease::class)->orderBy('name');

        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->get();
    }

    public function interventions(bool $activeOnly = true): Collection
    {
        $query = $this->configuredQuery(Intervention::class)->orderBy('name');

        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->get();
    }

    public function campaignInterventions(int $campaignId): Collection
    {
        return $this->configuredQuery(CampaignInterventionModel::class)
            ->where('campaign_id', $campaignId)
            ->orderBy('campaign_intervention_id')
            ->get();
    }

    public function campaignInterventionExists(int $campaignId, int $interventionId): bool
    {
        return CampaignInterventionModel::query()
            ->where('campaign_id', $campaignId)
            ->where('intervention_id', $interventionId)
            ->exists();
    }

    public function findCampaignIntervention(int $campaignInterventionId): ?CampaignInterventionModel
    {
        return $this->configuredQuery(CampaignInterventionModel::class)
            ->find($campaignInterventionId);
    }

    public function lockCampaignIntervention(int $campaignInterventionId): CampaignInterventionModel
    {
        return CampaignInterventionModel::query()
            ->lockForUpdate()
            ->findOrFail($campaignInterventionId);
    }

    public function campaignInterventionHasHistory(int $campaignInterventionId): bool
    {
        return CampaignAssessmentIntervention::query()
            ->where('campaign_intervention_id', $campaignInterventionId)
            ->exists()
            || CampaignAssessmentWaiver::query()
                ->where('campaign_intervention_id', $campaignInterventionId)
                ->exists()
            || CampaignTarget::query()
                ->where('campaign_intervention_id', $campaignInterventionId)
                ->exists()
            || CampaignActivity::query()
                ->where('campaign_intervention_id', $campaignInterventionId)
                ->exists()
            || CampaignResourceAllocation::query()
                ->where('campaign_intervention_id', $campaignInterventionId)
                ->exists();
    }

    public function requiredAssessmentCampaignInterventionIds(int $campaignId): array
    {
        return CampaignInterventionModel::query()
            ->where('campaign_id', $campaignId)
            ->where('is_active', true)
            ->where('assessment_required', true)
            ->orderBy('campaign_intervention_id')
            ->pluck('campaign_intervention_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }

    public function createCampaignIntervention(array $data): CampaignInterventionModel
    {
        return CampaignInterventionModel::query()->create($data);
    }

    public function updateCampaignIntervention(
        int $campaignInterventionId,
        array $data
    ): CampaignInterventionModel {
        $configuration = CampaignInterventionModel::query()->findOrFail($campaignInterventionId);
        $configuration->update($data);

        return $configuration->refresh();
    }

    public function deleteCampaignIntervention(int $campaignInterventionId): bool
    {
        return (bool) CampaignInterventionModel::query()
            ->findOrFail($campaignInterventionId)
            ->delete();
    }

    public function campaignWards(int $campaignId): Collection
    {
        return $this->configuredQuery(CampaignWardModel::class)
            ->where('campaign_id', $campaignId)
            ->orderBy('campaign_ward_id')
            ->get();
    }

    public function campaignWardExists(int $campaignId, int $wardId): bool
    {
        return CampaignWardModel::query()
            ->where('campaign_id', $campaignId)
            ->where('ward_id', $wardId)
            ->exists();
    }

    public function wardExists(int $wardId): bool
    {
        return Ward::query()->whereKey($wardId)->exists();
    }

    public function findCampaignWard(int $campaignWardId): ?CampaignWardModel
    {
        return $this->configuredQuery(CampaignWardModel::class)
            ->find($campaignWardId);
    }

    public function lockCampaignWard(int $campaignWardId): CampaignWardModel
    {
        return CampaignWardModel::query()
            ->lockForUpdate()
            ->findOrFail($campaignWardId);
    }

    public function campaignWardHasHistory(int $campaignWardId): bool
    {
        return CampaignAssignment::query()
            ->where('campaign_ward_id', $campaignWardId)
            ->exists()
            || CampaignAssessmentWaiver::query()
                ->where('campaign_ward_id', $campaignWardId)
                ->exists()
            || CampaignTarget::query()
                ->where('campaign_ward_id', $campaignWardId)
                ->exists()
            || CampaignResourceAllocation::query()
                ->where('campaign_ward_id', $campaignWardId)
                ->exists();
    }

    public function createCampaignWard(int $campaignId, int $wardId): CampaignWardModel
    {
        return CampaignWardModel::query()->create([
            'campaign_id' => $campaignId,
            'ward_id' => $wardId,
        ]);
    }

    public function deleteCampaignWard(int $campaignWardId): bool
    {
        return (bool) CampaignWardModel::query()
            ->findOrFail($campaignWardId)
            ->delete();
    }

    public function campaignResources(bool $activeOnly = true): Collection
    {
        $query = $this->configuredQuery(CampaignResourceModel::class)
            ->orderBy('name');

        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->get();
    }

    public function lockCampaignResource(int $resourceId): CampaignResourceModel
    {
        return CampaignResourceModel::query()
            ->lockForUpdate()
            ->findOrFail($resourceId);
    }

    public function effectiveCampaignTarget(
        int $campaignWardId,
        int $campaignInterventionId
    ): ?CampaignTarget {
        $scope = CampaignWardModel::query()->findOrFail($campaignWardId);
        $effectivePlanId = CampaignPlanApproval::query()
            ->where('campaign_id', $scope->campaign_id)
            ->whereHas('status', fn (Builder $status): Builder => $status
                ->where('key', 'approved')
                ->whereHas('category', fn (Builder $category): Builder => $category
                    ->where('key', 'status')))
            ->orderByDesc('plan_version')
            ->value('campaign_plan_approval_id');

        if ($effectivePlanId === null) {
            return null;
        }

        return $this->configuredQuery(CampaignTarget::class)
            ->where('campaign_plan_approval_id', $effectivePlanId)
            ->where('campaign_ward_id', $campaignWardId)
            ->where('campaign_intervention_id', $campaignInterventionId)
            ->first();
    }

    public function findCampaignResourceAllocation(int $allocationId): ?CampaignResourceAllocation
    {
        return $this->configuredQuery(CampaignResourceAllocation::class)
            ->find($allocationId);
    }

    public function lockCampaignResourceAllocation(
        int $allocationId
    ): CampaignResourceAllocation {
        return CampaignResourceAllocation::query()
            ->with('status.category')
            ->lockForUpdate()
            ->findOrFail($allocationId);
    }

    public function latestCampaignResourceAllocationForScope(
        int $campaignWardId,
        int $campaignInterventionId,
        int $resourceId,
        bool $lock = false
    ): ?CampaignResourceAllocation {
        $query = CampaignResourceAllocation::query()
            ->with('status.category')
            ->where('campaign_ward_id', $campaignWardId)
            ->where('campaign_intervention_id', $campaignInterventionId)
            ->where('campaign_resource_id', $resourceId)
            ->orderByDesc('allocation_version');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function nextCampaignResourceAllocationVersion(
        int $campaignWardId,
        int $campaignInterventionId,
        int $resourceId
    ): int {
        return (int) CampaignResourceAllocation::query()
            ->where('campaign_ward_id', $campaignWardId)
            ->where('campaign_intervention_id', $campaignInterventionId)
            ->where('campaign_resource_id', $resourceId)
            ->max('allocation_version') + 1;
    }

    public function createCampaignResourceAllocation(array $data): CampaignResourceAllocation
    {
        return CampaignResourceAllocation::query()->create($data);
    }

    public function updateCampaignResourceAllocation(
        int $allocationId,
        array $data
    ): CampaignResourceAllocation {
        $allocation = CampaignResourceAllocation::query()->findOrFail($allocationId);
        $allocation->update($data);

        return $allocation->refresh();
    }

    public function effectiveCampaignResourceAllocationForScope(
        int $campaignWardId,
        int $campaignInterventionId,
        int $resourceId
    ): ?CampaignResourceAllocation {
        if ($this->campaignResourceAllocationSeriesCancelled(
            $campaignWardId,
            $campaignInterventionId,
            $resourceId
        )) {
            return null;
        }

        return $this->configuredQuery(CampaignResourceAllocation::class)
            ->where('campaign_ward_id', $campaignWardId)
            ->where('campaign_intervention_id', $campaignInterventionId)
            ->where('campaign_resource_id', $resourceId)
            ->whereHas('status', fn (Builder $status): Builder => $status
                ->where('key', 'approved')
                ->whereHas('category', fn (Builder $category): Builder => $category
                    ->where('key', 'status')))
            ->orderByDesc('allocation_version')
            ->first();
    }

    public function campaignResourceAllocationSeriesCancelled(
        int $campaignWardId,
        int $campaignInterventionId,
        int $resourceId
    ): bool {
        return CampaignResourceAllocation::query()
            ->where('campaign_ward_id', $campaignWardId)
            ->where('campaign_intervention_id', $campaignInterventionId)
            ->where('campaign_resource_id', $resourceId)
            ->whereHas('status', fn (Builder $status): Builder => $status
                ->where('key', 'cancelled')
                ->whereHas('category', fn (Builder $category): Builder => $category
                    ->where('key', 'status')))
            ->exists();
    }

    public function totalDispatchedQuantityForCampaignResourceAllocationSeries(
        int $campaignWardId,
        int $campaignInterventionId,
        int $resourceId
    ): int {
        $quantityChange = CampaignResourceMovement::query()
            ->where('event_type', 'dispatch')
            ->where('stock_location', 'central')
            ->where('quantity_change', '<', 0)
            ->whereHas('allocation', fn (Builder $allocation): Builder => $allocation
                ->where('campaign_ward_id', $campaignWardId)
                ->where('campaign_intervention_id', $campaignInterventionId)
                ->where('campaign_resource_id', $resourceId))
            ->sum('quantity_change');

        return max(0, -(int) $quantityChange);
    }

    public function assignmentsForCampaign(int $campaignId): Collection
    {
        return $this->configuredQuery(CampaignAssignment::class)
            ->whereHas(
                'campaignWard',
                fn (Builder $wards): Builder => $wards->where('campaign_id', $campaignId)
            )
            ->orderBy('campaign_ward_id')
            ->orderBy('assignment_version')
            ->get();
    }

    public function activeAssignmentsForCampaign(int $campaignId): Collection
    {
        return $this->configuredQuery(CampaignAssignment::class)
            ->whereHas(
                'campaignWard',
                fn (Builder $wards): Builder => $wards->where('campaign_id', $campaignId)
            )
            ->whereHas('status', fn (Builder $status): Builder => $status
                ->where('key', 'active')
                ->whereHas('category', fn (Builder $category): Builder => $category
                    ->where('key', 'status')))
            ->whereNull('ended_at')
            ->orderBy('campaign_ward_id')
            ->orderBy('health_worker_id')
            ->get();
    }

    public function activeAssignmentsForHealthWorker(int $healthWorkerId): Collection
    {
        return $this->configuredQuery(CampaignAssignment::class)
            ->where('health_worker_id', $healthWorkerId)
            ->whereNull('ended_at')
            ->whereHas('status', fn (Builder $status): Builder => $status
                ->where('key', 'active')
                ->whereHas('category', fn (Builder $category): Builder => $category
                    ->where('key', 'status')))
            ->orderBy('campaign_ward_id')
            ->orderByDesc('assignment_version')
            ->get();
    }

    public function assignmentHistoryForWard(int $campaignId, int $wardId): Collection
    {
        return $this->configuredQuery(CampaignAssignment::class)
            ->whereHas(
                'campaignWard',
                fn (Builder $wards): Builder => $wards
                    ->where('campaign_id', $campaignId)
                    ->where('ward_id', $wardId)
            )
            ->orderByDesc('assigned_at')
            ->orderByDesc('assignment_version')
            ->orderByDesc('campaign_assignment_id')
            ->get();
    }

    public function findCampaignAssignment(int $assignmentId): ?CampaignAssignment
    {
        return $this->configuredQuery(CampaignAssignment::class)->find($assignmentId);
    }

    public function findActiveAssignmentForWorker(
        int $assignmentId,
        int $healthWorkerId
    ): ?CampaignAssignment {
        return $this->configuredQuery(CampaignAssignment::class)
            ->whereKey($assignmentId)
            ->where('health_worker_id', $healthWorkerId)
            ->whereNull('ended_at')
            ->whereHas('status', fn (Builder $status): Builder => $status
                ->where('key', 'active')
                ->whereHas('category', fn (Builder $category): Builder => $category
                    ->where('key', 'status')))
            ->first();
    }

    public function isActiveHealthWorker(int $healthWorkerId): bool
    {
        $roleIds = Role::query()
            ->where('guard_name', 'web')
            ->get(['id', 'name'])
            ->filter(fn (Role $role): bool => Str::slug($role->name) === 'health-worker')
            ->modelKeys();

        if ($roleIds === []) {
            return false;
        }

        return User::query()
            ->whereKey($healthWorkerId)
            ->where('is_active', true)
            ->whereHas('roles', fn (Builder $roles): Builder => $roles
                ->where('roles.guard_name', 'web')
                ->whereIn('roles.id', $roleIds))
            ->exists();
    }

    public function activeAssignmentsForWard(int $campaignWardId, bool $lock = false): Collection
    {
        $query = CampaignAssignment::query()
            ->where('campaign_ward_id', $campaignWardId)
            ->whereNull('ended_at')
            ->whereHas('status', fn (Builder $status): Builder => $status
                ->where('key', 'active')
                ->whereHas('category', fn (Builder $category): Builder => $category
                    ->where('key', 'status')))
            ->orderBy('campaign_assignment_id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    public function assignmentPeriodOverlaps(
        int $campaignWardId,
        int $healthWorkerId,
        string $assignedAt,
        array $exceptAssignmentIds = []
    ): bool {
        $query = CampaignAssignment::query()
            ->where('campaign_ward_id', $campaignWardId)
            ->where('health_worker_id', $healthWorkerId)
            ->where(fn (Builder $assignments): Builder => $assignments
                ->whereNull('ended_at')
                ->orWhere('ended_at', '>', $assignedAt));

        if ($exceptAssignmentIds !== []) {
            $query->whereNotIn('campaign_assignment_id', $exceptAssignmentIds);
        }

        return $query->exists();
    }

    public function nextAssignmentVersion(int $campaignWardId, int $healthWorkerId): int
    {
        return (int) CampaignAssignment::query()
            ->where('campaign_ward_id', $campaignWardId)
            ->where('health_worker_id', $healthWorkerId)
            ->max('assignment_version') + 1;
    }

    public function lockCampaignAssignment(int $assignmentId): CampaignAssignment
    {
        return CampaignAssignment::query()
            ->with('status.category')
            ->lockForUpdate()
            ->findOrFail($assignmentId);
    }

    public function createCampaignAssignment(array $data): CampaignAssignment
    {
        return CampaignAssignment::query()->create($data);
    }

    public function updateCampaignAssignment(int $assignmentId, array $data): CampaignAssignment
    {
        $assignment = CampaignAssignment::query()->findOrFail($assignmentId);
        $assignment->update($data);

        return $assignment->refresh();
    }

    public function assessmentsForCampaign(int $campaignId): Collection
    {
        return $this->configuredQuery(CampaignAssessment::class)
            ->whereHas(
                'campaignAssignment.campaignWard',
                fn (Builder $wards): Builder => $wards->where('campaign_id', $campaignId)
            )
            ->orderBy('campaign_assignment_id')
            ->orderBy('revision')
            ->get();
    }

    public function assessmentHistoryForAssignment(int $assignmentId): Collection
    {
        return $this->configuredQuery(CampaignAssessment::class)
            ->where('campaign_assignment_id', $assignmentId)
            ->orderBy('revision')
            ->get();
    }

    public function assessmentInterventionEstimates(int $assessmentId): Collection
    {
        return $this->configuredQuery(CampaignAssessmentIntervention::class)
            ->where('campaign_assessment_id', $assessmentId)
            ->orderBy('campaign_intervention_id')
            ->get();
    }

    public function assessmentWaiverHistory(
        int $campaignWardId,
        int $campaignInterventionId
    ): Collection {
        return $this->configuredQuery(CampaignAssessmentWaiver::class)
            ->where('campaign_ward_id', $campaignWardId)
            ->where('campaign_intervention_id', $campaignInterventionId)
            ->orderBy('recorded_at')
            ->orderBy('campaign_assessment_waiver_id')
            ->get();
    }

    public function findCampaignAssessment(int $assessmentId): ?CampaignAssessment
    {
        return $this->configuredQuery(CampaignAssessment::class)->find($assessmentId);
    }

    public function lockCampaignAssessment(int $assessmentId): CampaignAssessment
    {
        return CampaignAssessment::query()
            ->with('status.category', 'campaignAssignment.campaignWard')
            ->lockForUpdate()
            ->findOrFail($assessmentId);
    }

    public function lockLatestAssessmentForAssignment(int $assignmentId): ?CampaignAssessment
    {
        return CampaignAssessment::query()
            ->with('status.category')
            ->where('campaign_assignment_id', $assignmentId)
            ->orderByDesc('revision')
            ->lockForUpdate()
            ->first();
    }

    public function createCampaignAssessment(array $data): CampaignAssessment
    {
        return CampaignAssessment::query()->create($data);
    }

    public function updateCampaignAssessment(int $assessmentId, array $data): CampaignAssessment
    {
        $assessment = CampaignAssessment::query()->findOrFail($assessmentId);
        $assessment->update($data);

        return $assessment->refresh();
    }

    public function findCampaignAssessmentIntervention(
        int $assessmentInterventionId
    ): ?CampaignAssessmentIntervention {
        return $this->configuredQuery(CampaignAssessmentIntervention::class)
            ->find($assessmentInterventionId);
    }

    public function createCampaignAssessmentIntervention(
        array $data
    ): CampaignAssessmentIntervention {
        return CampaignAssessmentIntervention::query()->create($data);
    }

    public function deleteAssessmentInterventionEstimates(int $assessmentId): int
    {
        return CampaignAssessmentIntervention::query()
            ->where('campaign_assessment_id', $assessmentId)
            ->delete();
    }

    public function isLatestAssessmentRevision(CampaignAssessment $assessment): bool
    {
        return ! CampaignAssessment::query()
            ->where('campaign_assignment_id', $assessment->campaign_assignment_id)
            ->where('revision', '>', $assessment->revision)
            ->exists();
    }

    public function lockLatestAssessmentWaiver(
        int $campaignWardId,
        int $campaignInterventionId
    ): ?CampaignAssessmentWaiver {
        return CampaignAssessmentWaiver::query()
            ->where('campaign_ward_id', $campaignWardId)
            ->where('campaign_intervention_id', $campaignInterventionId)
            ->orderByDesc('recorded_at')
            ->orderByDesc('campaign_assessment_waiver_id')
            ->lockForUpdate()
            ->first();
    }

    public function findCampaignAssessmentWaiver(int $waiverId): ?CampaignAssessmentWaiver
    {
        return $this->configuredQuery(CampaignAssessmentWaiver::class)->find($waiverId);
    }

    public function lockCampaignAssessmentWaiver(int $waiverId): CampaignAssessmentWaiver
    {
        return CampaignAssessmentWaiver::query()
            ->lockForUpdate()
            ->findOrFail($waiverId);
    }

    public function createCampaignAssessmentWaiver(array $data): CampaignAssessmentWaiver
    {
        return CampaignAssessmentWaiver::query()->create($data);
    }

    public function lockLatestPlanForCampaign(int $campaignId): ?CampaignPlanApproval
    {
        return CampaignPlanApproval::query()
            ->with('status.category')
            ->where('campaign_id', $campaignId)
            ->orderByDesc('plan_version')
            ->lockForUpdate()
            ->first();
    }

    public function findCampaignPlanApproval(int $planApprovalId): ?CampaignPlanApproval
    {
        return $this->configuredQuery(CampaignPlanApproval::class)->find($planApprovalId);
    }

    public function lockCampaignPlanApproval(int $planApprovalId): CampaignPlanApproval
    {
        return CampaignPlanApproval::query()
            ->with('status.category')
            ->lockForUpdate()
            ->findOrFail($planApprovalId);
    }

    public function nextCampaignPlanVersion(int $campaignId): int
    {
        return (int) CampaignPlanApproval::query()
            ->where('campaign_id', $campaignId)
            ->max('plan_version') + 1;
    }

    public function createCampaignPlanApproval(array $data): CampaignPlanApproval
    {
        return CampaignPlanApproval::query()->create($data);
    }

    public function updateCampaignPlanApproval(
        int $planApprovalId,
        array $data
    ): CampaignPlanApproval {
        $plan = CampaignPlanApproval::query()->findOrFail($planApprovalId);
        $plan->update($data);

        return $plan->refresh();
    }

    public function findCampaignTarget(int $targetId): ?CampaignTarget
    {
        return $this->configuredQuery(CampaignTarget::class)->find($targetId);
    }

    public function lockCampaignTarget(int $targetId): CampaignTarget
    {
        return CampaignTarget::query()
            ->lockForUpdate()
            ->findOrFail($targetId);
    }

    public function createCampaignTarget(array $data): CampaignTarget
    {
        return CampaignTarget::query()->create($data);
    }

    public function updateCampaignTarget(int $targetId, array $data): CampaignTarget
    {
        $target = CampaignTarget::query()->findOrFail($targetId);
        $target->update($data);

        return $target->refresh();
    }

    public function deleteCampaignTarget(int $targetId): bool
    {
        return (bool) CampaignTarget::query()->findOrFail($targetId)->delete();
    }

    public function planApprovals(int $campaignId): Collection
    {
        return $this->configuredQuery(CampaignPlanApproval::class)
            ->where('campaign_id', $campaignId)
            ->orderBy('plan_version')
            ->get();
    }

    public function targetsForPlanVersion(int $planApprovalId): Collection
    {
        return $this->configuredQuery(CampaignTarget::class)
            ->where('campaign_plan_approval_id', $planApprovalId)
            ->orderBy('campaign_ward_id')
            ->orderBy('campaign_intervention_id')
            ->get();
    }

    public function effectiveApprovedPlan(int $campaignId): ?CampaignPlanApproval
    {
        return $this->configuredQuery(CampaignPlanApproval::class)
            ->where('campaign_id', $campaignId)
            ->whereHas('status', fn (Builder $status): Builder => $status
                ->where('key', 'approved')
                ->whereHas('category', fn (Builder $category): Builder => $category
                    ->where('key', 'status')))
            ->orderByDesc('plan_version')
            ->first();
    }

    public function activitiesForCampaign(int $campaignId, array $filters = []): Collection
    {
        $query = $this->configuredQuery(CampaignActivity::class)
            ->whereHas(
                'campaignAssignment.campaignWard',
                fn (Builder $wards): Builder => $wards->where('campaign_id', $campaignId)
            );

        foreach ([
            'campaign_assignment_id',
            'campaign_intervention_id',
            'campaign_target_id',
        ] as $column) {
            if (! empty($filters[$column])) {
                $query->where($column, $filters[$column]);
            }
        }

        if (! empty($filters['from'])) {
            $query->whereDate('activity_at', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('activity_at', '<=', $filters['to']);
        }

        return $query
            ->orderByDesc('activity_at')
            ->orderByDesc('campaign_activity_id')
            ->get();
    }

    public function createCampaignActivity(array $data): CampaignActivity
    {
        return CampaignActivity::query()->create($data);
    }

    public function createCampaignIndividualRecord(array $data): CampaignIndividualRecord
    {
        return CampaignIndividualRecord::query()->create($data);
    }

    public function createCampaignAggregateTally(array $data): CampaignAggregateTally
    {
        return CampaignAggregateTally::query()->create($data);
    }

    public function individualRecordsForActivity(int $activityId): Collection
    {
        return $this->configuredQuery(CampaignIndividualRecord::class)
            ->where('campaign_activity_id', $activityId)
            ->orderBy('recorded_at')
            ->orderBy('campaign_individual_record_id')
            ->get();
    }

    public function participantReferencesForCampaign(int $campaignId): array
    {
        return CampaignIndividualRecord::query()
            ->whereNotNull('participant_ref')
            ->whereHas(
                'campaignActivity.campaignAssignment.campaignWard',
                fn (Builder $wards): Builder => $wards->where('campaign_id', $campaignId)
            )
            ->distinct()
            ->orderBy('participant_ref')
            ->pluck('participant_ref')
            ->map(static fn ($reference): string => (string) $reference)
            ->all();
    }

    public function participantReferenceExistsInCampaign(
        int $campaignId,
        string $participantReference
    ): bool {
        return CampaignIndividualRecord::query()
            ->where('participant_ref', $participantReference)
            ->whereHas(
                'campaignActivity.campaignAssignment.campaignWard',
                fn (Builder $wards): Builder => $wards->where('campaign_id', $campaignId)
            )
            ->exists();
    }

    public function aggregateTalliesForActivity(int $activityId): Collection
    {
        return $this->configuredQuery(CampaignAggregateTally::class)
            ->where('campaign_activity_id', $activityId)
            ->orderBy('tallied_at')
            ->orderBy('campaign_aggregate_tally_id')
            ->get();
    }

    public function reportsForAssignment(int $assignmentId): Collection
    {
        return $this->configuredQuery(CampaignReport::class)
            ->where('campaign_assignment_id', $assignmentId)
            ->orderBy('period_start')
            ->orderBy('period_end')
            ->orderBy('revision')
            ->get();
    }

    public function reportRevisions(int $reportId): Collection
    {
        $report = CampaignReport::query()->findOrFail($reportId);

        return $this->configuredQuery(CampaignReport::class)
            ->where('campaign_assignment_id', $report->campaign_assignment_id)
            ->whereDate('period_start', $report->period_start)
            ->whereDate('period_end', $report->period_end)
            ->orderBy('revision')
            ->get();
    }

    public function resourceAllocationsForCampaign(int $campaignId): Collection
    {
        return $this->configuredQuery(CampaignResourceAllocation::class)
            ->whereHas(
                'campaignWard',
                fn (Builder $wards): Builder => $wards->where('campaign_id', $campaignId)
            )
            ->orderBy('campaign_ward_id')
            ->orderBy('campaign_intervention_id')
            ->orderBy('campaign_resource_id')
            ->orderBy('allocation_version')
            ->get();
    }

    public function allocationVersions(int $allocationId): Collection
    {
        $allocation = CampaignResourceAllocation::query()->findOrFail($allocationId);

        return $this->configuredQuery(CampaignResourceAllocation::class)
            ->where('campaign_ward_id', $allocation->campaign_ward_id)
            ->where('campaign_intervention_id', $allocation->campaign_intervention_id)
            ->where('campaign_resource_id', $allocation->campaign_resource_id)
            ->orderBy('allocation_version')
            ->get();
    }

    public function resourceMovementsForAllocation(int $allocationId): Collection
    {
        return $this->configuredQuery(CampaignResourceMovement::class)
            ->where('campaign_resource_allocation_id', $allocationId)
            ->orderBy('movement_at')
            ->orderBy('campaign_resource_movement_id')
            ->get();
    }

    public function resourceMovementHistoryForAllocation(int $allocationId): Collection
    {
        $allocation = CampaignResourceAllocation::query()->findOrFail($allocationId);
        $allocationIds = CampaignResourceAllocation::query()
            ->where('campaign_ward_id', $allocation->campaign_ward_id)
            ->where('campaign_intervention_id', $allocation->campaign_intervention_id)
            ->where('campaign_resource_id', $allocation->campaign_resource_id)
            ->select('campaign_resource_allocation_id');

        return $this->configuredQuery(CampaignResourceMovement::class)
            ->whereIn('campaign_resource_allocation_id', $allocationIds)
            ->orderBy('movement_at')
            ->orderBy('campaign_resource_movement_id')
            ->get();
    }

    private function campaignQuery(): Builder
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        return $query;
    }

    private function configuredQuery(string $modelClass): Builder
    {
        $model = app($modelClass);

        return $model->newQuery()->with(
            config('eager.models.'.$modelClass.'.eager_load', [])
        );
    }
}
