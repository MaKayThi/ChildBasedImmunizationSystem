<?php

namespace App\Services;

use App\Contracts\CampaignInterface;
use App\Models\Campaign;
use App\Models\CampaignActivity;
use App\Models\CampaignAssessment;
use App\Models\CampaignAssessmentWaiver;
use App\Models\CampaignAssignment;
use App\Models\CampaignIntervention;
use App\Models\CampaignPlanApproval;
use App\Models\CampaignResourceAllocation;
use App\Models\CampaignTarget;
use App\Models\CampaignWard;
use App\Models\MasterDataItem;
use App\Models\User;
use App\Support\ParentPortalAccess;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CampaignService extends Common
{
    protected CampaignInterface $campaignRepository;

    public function __construct(CampaignInterface $repository)
    {
        parent::__construct($repository);

        $this->campaignRepository = $repository;
    }

    public function paginateCampaigns(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->campaignRepository->paginateCampaigns($filters, $perPage);
    }

    public function findCampaign(int $campaignId): ?Campaign
    {
        return $this->campaignRepository->findCampaign($campaignId);
    }

    public function canUpdateCampaign(Campaign $campaign): bool
    {
        return ! in_array($this->campaignStatusKey($campaign), ['closed', 'cancelled'], true);
    }

    public function canConfigureCampaign(Campaign $campaign): bool
    {
        return in_array($this->campaignStatusKey($campaign), ['draft', 'planning'], true);
    }

    public function canAssignHealthWorkersToCampaign(Campaign $campaign): bool
    {
        return in_array(
            $this->campaignStatusKey($campaign),
            ['draft', 'planning', 'active'],
            true
        );
    }

    public function canAddCampaignIntervention(Campaign $campaign): bool
    {
        return $this->canConfigureCampaign($campaign)
            && ! $this->campaignRepository->campaignHasApprovedPlan(
                (int) $campaign->campaign_id
            );
    }

    public function canChangeCampaignIntervention(
        Campaign $campaign,
        int $campaignInterventionId
    ): bool {
        return $this->canAddCampaignIntervention($campaign)
            && ! $this->campaignRepository->campaignInterventionHasHistory(
                $campaignInterventionId
            );
    }

    public function canRemoveCampaignWard(Campaign $campaign, int $campaignWardId): bool
    {
        return $this->canConfigureCampaign($campaign)
            && ! $this->campaignRepository->campaignWardHasHistory($campaignWardId);
    }

    public function campaignHasProtectedHistory(int $campaignId): bool
    {
        return $this->campaignRepository->campaignHasProtectedHistory($campaignId);
    }

    public function createCampaign(array $data, User $actor): Campaign
    {
        $this->authorizeCampaignAdministration($actor);
        $data = $this->normalizeCampaignDateFields($data);
        $this->rejectUnexpectedFields($data, [
            'campaign_code',
            'name',
            'campaign_type',
            'disease_id',
            'starts_on',
            'ends_on',
            'description',
            'status_value_id',
        ]);

        $data['campaign_code'] = $this->normalizeCampaignCode($data['campaign_code'] ?? null);
        $validated = $this->validateCampaignFields($data);
        $draftStatusId = $this->campaignRepository->campaignStatusId('draft');

        if ($draftStatusId === null) {
            throw ValidationException::withMessages([
                'status_value_id' => 'The general Draft status is unavailable.',
            ]);
        }

        if (isset($data['status_value_id']) && (int) $data['status_value_id'] !== $draftStatusId) {
            throw ValidationException::withMessages([
                'status_value_id' => 'Campaigns must be created with Draft status.',
            ]);
        }

        if (! $this->campaignRepository->activeDiseaseExists((int) $validated['disease_id'])) {
            throw ValidationException::withMessages([
                'disease_id' => 'Choose an active Disease.',
            ]);
        }

        if ($this->campaignRepository->campaignCodeExists($validated['campaign_code'])) {
            throw ValidationException::withMessages([
                'campaign_code' => 'This Campaign Code is already in use.',
            ]);
        }

        $campaignData = Arr::only($validated, [
            'campaign_code',
            'name',
            'campaign_type',
            'disease_id',
            'starts_on',
            'ends_on',
            'description',
        ]);
        $campaignData['status_value_id'] = $draftStatusId;
        $campaignData['created_by_user_id'] = $actor->getKey();

        try {
            return DB::transaction(
                fn (): Campaign => $this->campaignRepository->createCampaign($campaignData)
            );
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception, 'campaigns_campaign_code_uq')) {
                throw ValidationException::withMessages([
                    'campaign_code' => 'This Campaign Code is already in use.',
                ]);
            }

            throw $exception;
        }
    }

    public function updateCampaign(int $campaignId, array $data, User $actor): Campaign
    {
        $this->authorizeCampaignAdministration($actor);
        $data = $this->normalizeCampaignDateFields($data);
        $this->rejectUnexpectedFields($data, [
            'campaign_code',
            'name',
            'campaign_type',
            'disease_id',
            'starts_on',
            'ends_on',
            'description',
        ]);

        return DB::transaction(function () use ($campaignId, $data): Campaign {
            $campaign = $this->campaignRepository->lockCampaign($campaignId);
            $this->assertCampaignNotClosedOrCancelled($campaign);

            if (array_key_exists('campaign_code', $data)) {
                $requestedCode = $this->normalizeCampaignCode($data['campaign_code']);

                if ($requestedCode !== $campaign->campaign_code) {
                    throw ValidationException::withMessages([
                        'campaign_code' => 'Campaign Code cannot be changed through ordinary updates.',
                    ]);
                }

                unset($data['campaign_code']);
            }

            if ($data === []) {
                return $campaign;
            }

            $candidate = array_merge([
                'campaign_code' => $campaign->campaign_code,
                'name' => $campaign->name,
                'campaign_type' => $campaign->campaign_type,
                'disease_id' => $campaign->disease_id,
                'starts_on' => $campaign->starts_on->toDateString(),
                'ends_on' => $campaign->ends_on->toDateString(),
                'description' => $campaign->description,
            ], $data);
            $validated = $this->validateCampaignFields($candidate);

            if (
                (int) $validated['disease_id'] !== (int) $campaign->disease_id
                && ! $this->campaignRepository->activeDiseaseExists((int) $validated['disease_id'])
            ) {
                throw ValidationException::withMessages([
                    'disease_id' => 'Choose an active Disease.',
                ]);
            }

            $protectedFieldsChanged = $validated['disease_id'] != $campaign->disease_id
                || $validated['campaign_type'] !== $campaign->campaign_type
                || $validated['starts_on'] != $campaign->starts_on->toDateString()
                || $validated['ends_on'] != $campaign->ends_on->toDateString();

            if (
                $protectedFieldsChanged
                && $this->campaignRepository->campaignHasProtectedHistory($campaignId)
            ) {
                throw ValidationException::withMessages([
                    'campaign' => 'Disease, type, and period cannot change after planning or field records exist.',
                ]);
            }

            if ($this->campaignRepository->campaignCodeExists(
                $validated['campaign_code'],
                $campaignId
            )) {
                throw ValidationException::withMessages([
                    'campaign_code' => 'This Campaign Code is already in use.',
                ]);
            }

            $updateData = Arr::only($data, [
                'name',
                'campaign_type',
                'disease_id',
                'starts_on',
                'ends_on',
                'description',
            ]);

            try {
                return $this->campaignRepository->updateCampaign($campaignId, $updateData);
            } catch (QueryException $exception) {
                if ($this->isUniqueConstraintViolation($exception, 'campaigns_campaign_code_uq')) {
                    throw ValidationException::withMessages([
                        'campaign_code' => 'This Campaign Code is already in use.',
                    ]);
                }

                throw $exception;
            }
        });
    }

    public function campaignLifecycle(int $campaignId): ?Campaign
    {
        return $this->campaignRepository->campaignLifecycle($campaignId);
    }

    public function diseases(bool $activeOnly = true): Collection
    {
        return $this->campaignRepository->diseases($activeOnly);
    }

    public function interventions(bool $activeOnly = true): Collection
    {
        return $this->campaignRepository->interventions($activeOnly);
    }

    public function campaignInterventions(int $campaignId): Collection
    {
        return $this->campaignRepository->campaignInterventions($campaignId);
    }

    public function addInterventionToCampaign(
        int $campaignId,
        array $data,
        User $actor
    ): CampaignIntervention {
        $this->authorizeCampaignAdministration($actor);
        $this->rejectUnexpectedFields($data, [
            'intervention_id',
            'assessment_required',
            'resource_required',
            'recording_mode',
            'protocol_reference',
            'protocol_version',
            'is_active',
        ]);

        $validated = Validator::make($data, [
            'intervention_id' => ['required', 'integer'],
            'assessment_required' => ['sometimes', 'boolean'],
            'resource_required' => ['sometimes', 'boolean'],
            'recording_mode' => ['required', Rule::in(['individual', 'aggregate'])],
            'protocol_reference' => ['nullable', 'string', 'max:255'],
            'protocol_version' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ])->validate();

        if (! $this->campaignRepository->activeInterventionExists((int) $validated['intervention_id'])) {
            throw ValidationException::withMessages([
                'intervention_id' => 'Choose an active Intervention.',
            ]);
        }

        try {
            return DB::transaction(function () use ($campaignId, $validated): CampaignIntervention {
                $campaign = $this->campaignRepository->lockCampaign($campaignId);
                $this->assertCampaignConfigurationWindow($campaign);

                if ($this->campaignRepository->campaignHasApprovedPlan($campaignId)) {
                    throw ValidationException::withMessages([
                        'intervention_id' => 'Interventions cannot change after a Plan is approved.',
                    ]);
                }

                if ($this->campaignRepository->campaignInterventionExists(
                    $campaignId,
                    (int) $validated['intervention_id']
                )) {
                    throw ValidationException::withMessages([
                        'intervention_id' => 'This Intervention is already configured for the Campaign.',
                    ]);
                }

                return $this->campaignRepository->createCampaignIntervention([
                    'campaign_id' => $campaignId,
                    'intervention_id' => (int) $validated['intervention_id'],
                    'assessment_required' => (bool) ($validated['assessment_required'] ?? false),
                    'resource_required' => (bool) ($validated['resource_required'] ?? false),
                    'recording_mode' => $validated['recording_mode'],
                    'protocol_reference' => $validated['protocol_reference'] ?? null,
                    'protocol_version' => $validated['protocol_version'] ?? null,
                    'is_active' => (bool) ($validated['is_active'] ?? true),
                ]);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception, 'camp_int_campaign_type_uq')) {
                throw ValidationException::withMessages([
                    'intervention_id' => 'This Intervention is already configured for the Campaign.',
                ]);
            }

            throw $exception;
        }
    }

    public function updateCampaignInterventionConfiguration(
        int $campaignInterventionId,
        array $data,
        User $actor
    ): CampaignIntervention {
        $this->authorizeCampaignAdministration($actor);
        $this->rejectUnexpectedFields($data, [
            'assessment_required',
            'resource_required',
            'recording_mode',
            'protocol_reference',
            'protocol_version',
            'is_active',
        ]);

        $validated = Validator::make($data, [
            'assessment_required' => ['sometimes', 'boolean'],
            'resource_required' => ['sometimes', 'boolean'],
            'recording_mode' => ['sometimes', Rule::in(['individual', 'aggregate'])],
            'protocol_reference' => ['sometimes', 'nullable', 'string', 'max:255'],
            'protocol_version' => ['sometimes', 'nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ])->validate();

        if ($validated === []) {
            $configuration = $this->campaignRepository->findCampaignIntervention(
                $campaignInterventionId
            );

            if ($configuration === null) {
                throw (new ModelNotFoundException)
                    ->setModel(CampaignIntervention::class, [$campaignInterventionId]);
            }

            return $configuration;
        }

        $existing = $this->campaignRepository->findCampaignIntervention($campaignInterventionId);

        if ($existing === null) {
            throw (new ModelNotFoundException)
                ->setModel(CampaignIntervention::class, [$campaignInterventionId]);
        }

        return DB::transaction(function () use ($campaignInterventionId, $existing, $validated): CampaignIntervention {
            $campaign = $this->campaignRepository->lockCampaign((int) $existing->campaign_id);
            $this->assertCampaignConfigurationWindow($campaign);
            $configuration = $this->campaignRepository->lockCampaignIntervention(
                $campaignInterventionId
            );

            if (
                $this->campaignRepository->campaignHasApprovedPlan((int) $campaign->campaign_id)
                || $this->campaignRepository->campaignInterventionHasHistory($campaignInterventionId)
            ) {
                throw ValidationException::withMessages([
                    'campaign_intervention' => 'Intervention configuration is in use by historical Campaign records.',
                ]);
            }

            return $this->campaignRepository->updateCampaignIntervention(
                (int) $configuration->campaign_intervention_id,
                $validated
            );
        });
    }

    public function removeCampaignIntervention(
        int $campaignInterventionId,
        User $actor
    ): bool {
        $this->authorizeCampaignAdministration($actor);
        $existing = $this->campaignRepository->findCampaignIntervention($campaignInterventionId);

        if ($existing === null) {
            throw (new ModelNotFoundException)
                ->setModel(CampaignIntervention::class, [$campaignInterventionId]);
        }

        return DB::transaction(function () use ($campaignInterventionId, $existing): bool {
            $campaign = $this->campaignRepository->lockCampaign((int) $existing->campaign_id);
            $this->assertCampaignConfigurationWindow($campaign);
            $this->campaignRepository->lockCampaignIntervention($campaignInterventionId);

            if (
                $this->campaignRepository->campaignHasApprovedPlan((int) $campaign->campaign_id)
                || $this->campaignRepository->campaignInterventionHasHistory($campaignInterventionId)
            ) {
                throw ValidationException::withMessages([
                    'campaign_intervention' => 'Intervention configuration is in use by historical Campaign records.',
                ]);
            }

            return $this->campaignRepository->deleteCampaignIntervention(
                $campaignInterventionId
            );
        });
    }

    public function campaignWards(int $campaignId): Collection
    {
        return $this->campaignRepository->campaignWards($campaignId);
    }

    public function findCampaignWard(int $campaignWardId): ?CampaignWard
    {
        return $this->campaignRepository->findCampaignWard($campaignWardId);
    }

    public function addWardToCampaign(int $campaignId, int $wardId, User $actor): CampaignWard
    {
        $this->authorizeCampaignAdministration($actor);

        if (! $this->campaignRepository->wardExists($wardId)) {
            throw ValidationException::withMessages([
                'ward_id' => 'Choose an existing Ward.',
            ]);
        }

        try {
            return DB::transaction(function () use ($campaignId, $wardId): CampaignWard {
                $campaign = $this->campaignRepository->lockCampaign($campaignId);
                $this->assertCampaignConfigurationWindow($campaign);

                if ($this->campaignRepository->campaignWardExists($campaignId, $wardId)) {
                    throw ValidationException::withMessages([
                        'ward_id' => 'This Ward is already in the Campaign scope.',
                    ]);
                }

                return $this->campaignRepository->createCampaignWard($campaignId, $wardId);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception, 'camp_wards_campaign_ward_uq')) {
                throw ValidationException::withMessages([
                    'ward_id' => 'This Ward is already in the Campaign scope.',
                ]);
            }

            throw $exception;
        }
    }

    public function removeCampaignWard(int $campaignWardId, User $actor): bool
    {
        $this->authorizeCampaignAdministration($actor);
        $existing = $this->campaignRepository->findCampaignWard($campaignWardId);

        if ($existing === null) {
            throw (new ModelNotFoundException)
                ->setModel(CampaignWard::class, [$campaignWardId]);
        }

        return DB::transaction(function () use ($campaignWardId, $existing): bool {
            $campaign = $this->campaignRepository->lockCampaign((int) $existing->campaign_id);
            $this->assertCampaignConfigurationWindow($campaign);
            $this->campaignRepository->lockCampaignWard($campaignWardId);

            if ($this->campaignRepository->campaignWardHasHistory($campaignWardId)) {
                throw ValidationException::withMessages([
                    'campaign_ward' => 'This Ward scope has historical Campaign records and cannot be removed.',
                ]);
            }

            return $this->campaignRepository->deleteCampaignWard($campaignWardId);
        });
    }

    public function campaignResources(bool $activeOnly = true): Collection
    {
        return $this->campaignRepository->campaignResources($activeOnly);
    }

    public function assignmentsForCampaign(int $campaignId): Collection
    {
        return $this->campaignRepository->assignmentsForCampaign($campaignId);
    }

    public function activeAssignmentsForCampaign(int $campaignId): Collection
    {
        return $this->campaignRepository->activeAssignmentsForCampaign($campaignId);
    }

    public function activeAssignmentsForHealthWorker(User $worker): Collection
    {
        $this->authorizeCampaignHealthWorker($worker);

        return $this->campaignRepository->activeAssignmentsForHealthWorker(
            (int) $worker->getKey()
        );
    }

    public function campaignActivityDataForAssignment(
        int $assignmentId,
        User $worker
    ): ?array {
        $this->authorizeCampaignHealthWorker($worker);
        $assignment = $this->campaignRepository->findActiveAssignmentForWorker(
            $assignmentId,
            (int) $worker->getKey()
        );

        if ($assignment === null) {
            return null;
        }

        $assignment->loadMissing('campaignWard.campaign.status.category');
        $scope = $assignment->campaignWard;
        $campaign = $scope?->campaign;

        if ($scope === null || $campaign === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignAssignment::class,
                [$assignmentId]
            );
        }

        $plan = $this->campaignRepository->effectiveApprovedPlan(
            (int) $campaign->campaign_id
        );
        $targets = $plan === null
            ? collect()
            : $this->campaignRepository->targetsForPlanVersion(
                (int) $plan->campaign_plan_approval_id
            );
        $configurations = $this->campaignRepository
            ->campaignInterventions((int) $campaign->campaign_id)
            ->keyBy('campaign_intervention_id');
        $recordingOptions = $targets
            ->where('campaign_ward_id', $scope->campaign_ward_id)
            ->map(function (CampaignTarget $target) use ($configurations): ?array {
                $configuration = $configurations->get(
                    (int) $target->campaign_intervention_id
                );

                if (
                    ! $configuration instanceof CampaignIntervention
                    || ! $configuration->is_active
                    || ! in_array($configuration->recording_mode, ['individual', 'aggregate'], true)
                ) {
                    return null;
                }

                return [
                    'configuration' => $configuration,
                    'target' => $target,
                ];
            })
            ->filter()
            ->values();

        return [
            'assignment' => $assignment,
            'campaign' => $campaign,
            'canRecord' => $campaign->status?->key === 'active' && $plan !== null,
            'recordingOptions' => $recordingOptions,
            'participantReferences' => $this->campaignRepository
                ->participantReferencesForCampaign((int) $campaign->campaign_id),
            'activities' => $this->campaignRepository->activitiesForCampaign(
                (int) $campaign->campaign_id,
                ['campaign_assignment_id' => $assignmentId]
            ),
        ];
    }

    public function assignmentHistoryForWard(int $campaignId, int $wardId): Collection
    {
        return $this->campaignRepository->assignmentHistoryForWard($campaignId, $wardId);
    }

    public function findCampaignAssignment(int $assignmentId): ?CampaignAssignment
    {
        return $this->campaignRepository->findCampaignAssignment($assignmentId);
    }

    public function findActiveAssignmentForWorker(
        User $worker,
        int $assignmentId
    ): ?CampaignAssignment {
        if (! $this->campaignRepository->isActiveHealthWorker((int) $worker->getKey())) {
            return null;
        }

        return $this->campaignRepository->findActiveAssignmentForWorker(
            $assignmentId,
            (int) $worker->getKey()
        );
    }

    public function assignHealthWorkerToCampaignWard(
        int $campaignWardId,
        int $healthWorkerId,
        User $actor,
        ?string $assignedAt = null
    ): CampaignAssignment {
        $this->authorizeCampaignAdministration($actor);
        $assignedAt = $this->validatedAssignmentTime($assignedAt, 'assigned_at');
        $scope = $this->campaignRepository->findCampaignWard($campaignWardId);

        if ($scope === null) {
            throw (new ModelNotFoundException)
                ->setModel(CampaignWard::class, [$campaignWardId]);
        }

        try {
            return DB::transaction(function () use (
                $campaignWardId,
                $healthWorkerId,
                $actor,
                $assignedAt,
                $scope
            ): CampaignAssignment {
                $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
                $this->assertCampaignAssignmentWindow($campaign);
                $this->campaignRepository->lockCampaignWard($campaignWardId);

                if (! $this->campaignRepository->isActiveHealthWorker($healthWorkerId)) {
                    throw ValidationException::withMessages([
                        'health_worker_id' => 'Choose an active user with the Health Worker role.',
                    ]);
                }

                $activeStatusId = $this->campaignRepository->campaignStatusId('active');

                if ($activeStatusId === null) {
                    throw ValidationException::withMessages([
                        'status_value_id' => 'The general Active status is unavailable.',
                    ]);
                }

                if ($this->campaignRepository->assignmentPeriodOverlaps(
                    $campaignWardId,
                    $healthWorkerId,
                    $assignedAt->toDateTimeString()
                )) {
                    throw ValidationException::withMessages([
                        'health_worker_id' => 'This Health Worker already has an overlapping assignment for the Ward.',
                    ]);
                }

                return $this->campaignRepository->createCampaignAssignment([
                    'campaign_ward_id' => $campaignWardId,
                    'health_worker_id' => $healthWorkerId,
                    'assignment_version' => $this->campaignRepository->nextAssignmentVersion(
                        $campaignWardId,
                        $healthWorkerId
                    ),
                    'status_value_id' => $activeStatusId,
                    'assigned_by_user_id' => $actor->getKey(),
                    'assigned_at' => $assignedAt->toDateTimeString(),
                ]);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception, 'camp_assign_ward_worker_ver_uq')) {
                throw ValidationException::withMessages([
                    'health_worker_id' => 'A conflicting assignment version already exists.',
                ]);
            }

            throw $exception;
        }
    }

    public function reassignCampaignWard(
        int $campaignWardId,
        int $healthWorkerId,
        User $actor,
        ?string $assignedAt = null,
        ?string $endingReason = null
    ): CampaignAssignment {
        $this->authorizeCampaignAdministration($actor);
        $assignedAt = $this->validatedAssignmentTime($assignedAt, 'assigned_at');
        $scope = $this->campaignRepository->findCampaignWard($campaignWardId);

        if ($scope === null) {
            throw (new ModelNotFoundException)
                ->setModel(CampaignWard::class, [$campaignWardId]);
        }

        try {
            return DB::transaction(function () use (
                $campaignWardId,
                $healthWorkerId,
                $actor,
                $assignedAt,
                $endingReason,
                $scope
            ): CampaignAssignment {
                $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
                $this->assertCampaignAssignmentWindow($campaign);
                $this->campaignRepository->lockCampaignWard($campaignWardId);

                if (! $this->campaignRepository->isActiveHealthWorker($healthWorkerId)) {
                    throw ValidationException::withMessages([
                        'health_worker_id' => 'Choose an active user with the Health Worker role.',
                    ]);
                }

                $activeStatusId = $this->campaignRepository->campaignStatusId('active');
                $inactiveStatusId = $this->campaignRepository->campaignStatusId('inactive');

                if ($activeStatusId === null || $inactiveStatusId === null) {
                    throw ValidationException::withMessages([
                        'status_value_id' => 'The required general assignment statuses are unavailable.',
                    ]);
                }

                $activeAssignments = $this->campaignRepository->activeAssignmentsForWard(
                    $campaignWardId,
                    true
                );
                $exceptIds = $activeAssignments->modelKeys();

                foreach ($activeAssignments as $assignment) {
                    if ($assignedAt->lessThanOrEqualTo($assignment->assigned_at)) {
                        throw ValidationException::withMessages([
                            'assigned_at' => 'Reassignment must begin after the current assignment starts.',
                        ]);
                    }
                }

                if ($this->campaignRepository->assignmentPeriodOverlaps(
                    $campaignWardId,
                    $healthWorkerId,
                    $assignedAt->toDateTimeString(),
                    $exceptIds
                )) {
                    throw ValidationException::withMessages([
                        'health_worker_id' => 'This Health Worker has an overlapping historical assignment for the Ward.',
                    ]);
                }

                $reason = trim((string) $endingReason);
                $reason = $reason !== '' ? $reason : 'Reassigned to another Health Worker.';

                foreach ($activeAssignments as $assignment) {
                    $this->campaignRepository->updateCampaignAssignment(
                        (int) $assignment->campaign_assignment_id,
                        [
                            'status_value_id' => $inactiveStatusId,
                            'ended_at' => $assignedAt->toDateTimeString(),
                            'ending_reason' => $reason,
                        ]
                    );
                }

                return $this->campaignRepository->createCampaignAssignment([
                    'campaign_ward_id' => $campaignWardId,
                    'health_worker_id' => $healthWorkerId,
                    'assignment_version' => $this->campaignRepository->nextAssignmentVersion(
                        $campaignWardId,
                        $healthWorkerId
                    ),
                    'status_value_id' => $activeStatusId,
                    'assigned_by_user_id' => $actor->getKey(),
                    'assigned_at' => $assignedAt->toDateTimeString(),
                ]);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception, 'camp_assign_ward_worker_ver_uq')) {
                throw ValidationException::withMessages([
                    'health_worker_id' => 'A conflicting assignment version already exists.',
                ]);
            }

            throw $exception;
        }
    }

    public function endCampaignAssignment(
        int $assignmentId,
        User $actor,
        ?string $endedAt = null,
        ?string $endingReason = null
    ): CampaignAssignment {
        $this->authorizeCampaignAdministration($actor);
        $endedAt = $this->validatedAssignmentTime($endedAt, 'ended_at');
        $existing = $this->campaignRepository->findCampaignAssignment($assignmentId);

        if ($existing === null) {
            throw (new ModelNotFoundException)
                ->setModel(CampaignAssignment::class, [$assignmentId]);
        }

        return DB::transaction(function () use (
            $assignmentId,
            $existing,
            $endedAt,
            $endingReason
        ): CampaignAssignment {
            $this->campaignRepository->lockCampaignWard((int) $existing->campaign_ward_id);
            $assignment = $this->campaignRepository->lockCampaignAssignment($assignmentId);

            if (
                $assignment->ended_at !== null
                || $this->statusKey($assignment->status) !== 'active'
            ) {
                throw ValidationException::withMessages([
                    'assignment' => 'Only an active Campaign Assignment can be ended.',
                ]);
            }

            if ($endedAt->lessThanOrEqualTo($assignment->assigned_at)) {
                throw ValidationException::withMessages([
                    'ended_at' => 'The assignment end must be later than its start.',
                ]);
            }

            $inactiveStatusId = $this->campaignRepository->campaignStatusId('inactive');

            if ($inactiveStatusId === null) {
                throw ValidationException::withMessages([
                    'status_value_id' => 'The general Inactive status is unavailable.',
                ]);
            }

            return $this->campaignRepository->updateCampaignAssignment($assignmentId, [
                'status_value_id' => $inactiveStatusId,
                'ended_at' => $endedAt->toDateTimeString(),
                'ending_reason' => $endingReason,
            ]);
        });
    }

    public function createCampaignAssessment(
        int $assignmentId,
        array $data,
        User $worker
    ): CampaignAssessment {
        $this->authorizeCampaignHealthWorker($worker);
        $this->rejectUnexpectedFields($data, [
            'assessment_date',
            'assessment_method',
            'assessment_notes',
        ]);
        $validated = Validator::make($data, [
            'assessment_date' => ['required', 'date'],
            'assessment_method' => ['nullable', 'string', 'max:100'],
            'assessment_notes' => ['nullable', 'string'],
        ])->validate();
        $assignment = $this->campaignRepository->findCampaignAssignment($assignmentId);

        if ($assignment === null) {
            throw (new ModelNotFoundException)->setModel(CampaignAssignment::class, [$assignmentId]);
        }

        if ((int) $assignment->health_worker_id !== (int) $worker->getKey()) {
            throw new AuthorizationException('Assessments can only be created under your own Campaign Assignment.');
        }

        $scope = $this->campaignRepository->findCampaignWard((int) $assignment->campaign_ward_id);

        if ($scope === null) {
            throw (new ModelNotFoundException)->setModel(CampaignWard::class, [$assignment->campaign_ward_id]);
        }

        return DB::transaction(function () use ($assignmentId, $scope, $validated, $worker): CampaignAssessment {
            $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
            $this->assertCampaignNotClosedOrCancelled($campaign);
            $lockedAssignment = $this->campaignRepository->lockCampaignAssignment($assignmentId);
            $this->assertWorkerOwnsActiveAssignment($lockedAssignment, $worker);

            if ($this->campaignRepository->lockLatestAssessmentForAssignment($assignmentId) !== null) {
                throw ValidationException::withMessages([
                    'assessment' => 'An assessment history already exists. Returned assessments must be corrected as a new revision.',
                ]);
            }

            return $this->campaignRepository->createCampaignAssessment([
                'campaign_assignment_id' => $assignmentId,
                'revision' => 1,
                'status_value_id' => $this->requiredCampaignStatusId('draft'),
                'assessment_date' => $validated['assessment_date'],
                'assessment_method' => $validated['assessment_method'] ?? null,
                'assessment_notes' => $validated['assessment_notes'] ?? null,
                'submitted_by_user_id' => $worker->getKey(),
            ]);
        });
    }

    public function createCampaignAssessmentRevision(
        int $returnedAssessmentId,
        array $data,
        User $worker
    ): CampaignAssessment {
        $this->authorizeCampaignHealthWorker($worker);
        $this->rejectUnexpectedFields($data, [
            'assessment_date',
            'assessment_method',
            'assessment_notes',
        ]);
        $validated = Validator::make($data, [
            'assessment_date' => ['sometimes', 'required', 'date'],
            'assessment_method' => ['sometimes', 'nullable', 'string', 'max:100'],
            'assessment_notes' => ['sometimes', 'nullable', 'string'],
        ])->validate();
        $previous = $this->campaignRepository->findCampaignAssessment($returnedAssessmentId);

        if ($previous === null) {
            throw (new ModelNotFoundException)->setModel(CampaignAssessment::class, [$returnedAssessmentId]);
        }

        $assignment = $this->campaignRepository->findCampaignAssignment(
            (int) $previous->campaign_assignment_id
        );

        if ($assignment === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignAssignment::class,
                [$previous->campaign_assignment_id]
            );
        }

        if ((int) $assignment->health_worker_id !== (int) $worker->getKey()) {
            throw new AuthorizationException('Assessment revisions can only be created under your own Campaign Assignment.');
        }

        $scope = $this->campaignRepository->findCampaignWard((int) $assignment->campaign_ward_id);

        if ($scope === null) {
            throw (new ModelNotFoundException)->setModel(CampaignWard::class, [$assignment->campaign_ward_id]);
        }

        return DB::transaction(function () use (
            $returnedAssessmentId,
            $assignment,
            $scope,
            $validated,
            $worker
        ): CampaignAssessment {
            $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
            $this->assertCampaignNotClosedOrCancelled($campaign);
            $lockedAssignment = $this->campaignRepository->lockCampaignAssignment(
                (int) $assignment->campaign_assignment_id
            );
            $this->assertWorkerOwnsActiveAssignment($lockedAssignment, $worker);
            $latest = $this->campaignRepository->lockLatestAssessmentForAssignment(
                (int) $assignment->campaign_assignment_id
            );

            if (
                $latest === null
                || (int) $latest->campaign_assessment_id !== $returnedAssessmentId
                || $this->statusKey($latest->status) !== 'returned'
            ) {
                throw ValidationException::withMessages([
                    'assessment' => 'Only the latest Returned assessment can be corrected as a new revision.',
                ]);
            }

            $draftStatusId = $this->requiredCampaignStatusId('draft');
            $revision = $this->campaignRepository->createCampaignAssessment([
                'campaign_assignment_id' => $assignment->campaign_assignment_id,
                'revision' => (int) $latest->revision + 1,
                'status_value_id' => $draftStatusId,
                'assessment_date' => $validated['assessment_date']
                    ?? $latest->assessment_date->toDateString(),
                'assessment_method' => $validated['assessment_method']
                    ?? $latest->assessment_method,
                'assessment_notes' => $validated['assessment_notes']
                    ?? $latest->assessment_notes,
                'submitted_by_user_id' => $worker->getKey(),
                'supersedes_assessment_id' => $latest->campaign_assessment_id,
            ]);

            foreach ($this->campaignRepository->assessmentInterventionEstimates(
                (int) $latest->campaign_assessment_id
            ) as $estimate) {
                $this->campaignRepository->createCampaignAssessmentIntervention([
                    'campaign_assessment_id' => $revision->campaign_assessment_id,
                    'campaign_intervention_id' => $estimate->campaign_intervention_id,
                    'estimated_target_count' => $estimate->estimated_target_count,
                    'findings' => $estimate->findings,
                    'risk_details' => $estimate->risk_details,
                ]);
            }

            return $revision;
        });
    }

    public function updateCampaignAssessment(
        int $assessmentId,
        array $data,
        User $worker
    ): CampaignAssessment {
        $this->authorizeCampaignHealthWorker($worker);
        $this->rejectUnexpectedFields($data, [
            'assessment_date',
            'assessment_method',
            'assessment_notes',
        ]);
        $validated = Validator::make($data, [
            'assessment_date' => ['sometimes', 'required', 'date'],
            'assessment_method' => ['sometimes', 'nullable', 'string', 'max:100'],
            'assessment_notes' => ['sometimes', 'nullable', 'string'],
        ])->validate();

        if ($validated === []) {
            throw ValidationException::withMessages([
                'assessment' => 'Provide at least one editable assessment field.',
            ]);
        }

        $assessment = $this->campaignRepository->findCampaignAssessment($assessmentId);

        if ($assessment === null) {
            throw (new ModelNotFoundException)->setModel(CampaignAssessment::class, [$assessmentId]);
        }

        $assignment = $this->campaignRepository->findCampaignAssignment(
            (int) $assessment->campaign_assignment_id
        );

        if ($assignment === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignAssignment::class,
                [$assessment->campaign_assignment_id]
            );
        }

        if ((int) $assignment->health_worker_id !== (int) $worker->getKey()) {
            throw new AuthorizationException('Assessments can only be edited by their assigned Health Worker.');
        }

        $scope = $this->campaignRepository->findCampaignWard((int) $assignment->campaign_ward_id);

        if ($scope === null) {
            throw (new ModelNotFoundException)->setModel(CampaignWard::class, [$assignment->campaign_ward_id]);
        }

        return DB::transaction(function () use (
            $assessmentId,
            $assignment,
            $scope,
            $validated,
            $worker
        ): CampaignAssessment {
            $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
            $this->assertCampaignNotClosedOrCancelled($campaign);
            $lockedAssignment = $this->campaignRepository->lockCampaignAssignment(
                (int) $assignment->campaign_assignment_id
            );
            $this->assertWorkerOwnsActiveAssignment($lockedAssignment, $worker);
            $assessment = $this->campaignRepository->lockCampaignAssessment($assessmentId);

            if (
                $this->statusKey($assessment->status) !== 'draft'
                || ! $this->campaignRepository->isLatestAssessmentRevision($assessment)
            ) {
                throw ValidationException::withMessages([
                    'assessment' => 'Only the latest Draft assessment can be edited. Submitted and reviewed history is immutable.',
                ]);
            }

            return $this->campaignRepository->updateCampaignAssessment($assessmentId, $validated);
        });
    }

    public function replaceAssessmentInterventionEstimates(
        int $assessmentId,
        array $estimates,
        User $worker
    ): Collection {
        $this->authorizeCampaignHealthWorker($worker);
        $estimates = $this->validateAssessmentEstimateInput($estimates);
        $assessment = $this->campaignRepository->findCampaignAssessment($assessmentId);

        if ($assessment === null) {
            throw (new ModelNotFoundException)->setModel(CampaignAssessment::class, [$assessmentId]);
        }

        $assignment = $this->campaignRepository->findCampaignAssignment(
            (int) $assessment->campaign_assignment_id
        );

        if ($assignment === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignAssignment::class,
                [$assessment->campaign_assignment_id]
            );
        }

        if ((int) $assignment->health_worker_id !== (int) $worker->getKey()) {
            throw new AuthorizationException('Assessment estimates can only be edited by their assigned Health Worker.');
        }

        $scope = $this->campaignRepository->findCampaignWard((int) $assignment->campaign_ward_id);

        if ($scope === null) {
            throw (new ModelNotFoundException)->setModel(CampaignWard::class, [$assignment->campaign_ward_id]);
        }

        return DB::transaction(function () use (
            $assessmentId,
            $assignment,
            $scope,
            $estimates,
            $worker
        ): Collection {
            $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
            $this->assertCampaignNotClosedOrCancelled($campaign);
            $lockedAssignment = $this->campaignRepository->lockCampaignAssignment(
                (int) $assignment->campaign_assignment_id
            );
            $this->assertWorkerOwnsActiveAssignment($lockedAssignment, $worker);
            $assessment = $this->campaignRepository->lockCampaignAssessment($assessmentId);

            if (
                $this->statusKey($assessment->status) !== 'draft'
                || ! $this->campaignRepository->isLatestAssessmentRevision($assessment)
            ) {
                throw ValidationException::withMessages([
                    'assessment' => 'Only the latest Draft assessment estimates can be changed.',
                ]);
            }

            $prepared = [];

            foreach ($estimates as $index => $estimate) {
                $configuration = $this->campaignRepository->lockCampaignIntervention(
                    (int) $estimate['campaign_intervention_id']
                );

                if (
                    (int) $configuration->campaign_id !== (int) $scope->campaign_id
                    || ! $configuration->is_active
                ) {
                    throw ValidationException::withMessages([
                        "estimates.{$index}.campaign_intervention_id" => 'Choose an active Intervention configured for this Campaign.',
                    ]);
                }

                $prepared[] = [
                    'campaign_assessment_id' => $assessmentId,
                    'campaign_intervention_id' => $configuration->campaign_intervention_id,
                    'estimated_target_count' => $estimate['estimated_target_count'],
                    'findings' => $estimate['findings'] ?? null,
                    'risk_details' => $estimate['risk_details'] ?? null,
                ];
            }

            $this->campaignRepository->deleteAssessmentInterventionEstimates($assessmentId);

            foreach ($prepared as $estimate) {
                $this->campaignRepository->createCampaignAssessmentIntervention($estimate);
            }

            return $this->campaignRepository->assessmentInterventionEstimates($assessmentId);
        });
    }

    public function submitCampaignAssessment(int $assessmentId, User $worker): CampaignAssessment
    {
        $this->authorizeCampaignHealthWorker($worker);
        $assessment = $this->campaignRepository->findCampaignAssessment($assessmentId);

        if ($assessment === null) {
            throw (new ModelNotFoundException)->setModel(CampaignAssessment::class, [$assessmentId]);
        }

        $assignment = $this->campaignRepository->findCampaignAssignment(
            (int) $assessment->campaign_assignment_id
        );

        if ($assignment === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignAssignment::class,
                [$assessment->campaign_assignment_id]
            );
        }

        if ((int) $assignment->health_worker_id !== (int) $worker->getKey()) {
            throw new AuthorizationException('Assessments can only be submitted by their assigned Health Worker.');
        }

        $scope = $this->campaignRepository->findCampaignWard((int) $assignment->campaign_ward_id);

        if ($scope === null) {
            throw (new ModelNotFoundException)->setModel(CampaignWard::class, [$assignment->campaign_ward_id]);
        }

        return DB::transaction(function () use (
            $assessmentId,
            $assignment,
            $scope,
            $worker
        ): CampaignAssessment {
            $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
            $this->assertCampaignNotClosedOrCancelled($campaign);
            $lockedAssignment = $this->campaignRepository->lockCampaignAssignment(
                (int) $assignment->campaign_assignment_id
            );
            $this->assertWorkerOwnsActiveAssignment($lockedAssignment, $worker);
            $assessment = $this->campaignRepository->lockCampaignAssessment($assessmentId);

            if (
                $this->statusKey($assessment->status) !== 'draft'
                || ! $this->campaignRepository->isLatestAssessmentRevision($assessment)
            ) {
                throw ValidationException::withMessages([
                    'assessment' => 'Only the latest Draft assessment can be submitted.',
                ]);
            }

            $this->assertAssessmentEstimatesMatchCampaign($assessment, $scope);

            return $this->campaignRepository->updateCampaignAssessment($assessmentId, [
                'status_value_id' => $this->requiredCampaignStatusId('submitted'),
                'submitted_by_user_id' => $worker->getKey(),
                'submitted_at' => now(),
            ]);
        });
    }

    public function reviewCampaignAssessment(
        int $assessmentId,
        string $decision,
        ?string $reviewNotes,
        User $admin
    ): CampaignAssessment {
        $this->authorizeCampaignReviewer($admin);
        $validated = Validator::make([
            'decision' => $decision,
            'review_notes' => $reviewNotes,
        ], [
            'decision' => ['required', Rule::in(['approved', 'returned'])],
            'review_notes' => ['nullable', 'string'],
        ])->validate();
        $reviewNotes = trim((string) ($validated['review_notes'] ?? ''));

        if ($validated['decision'] === 'returned' && $reviewNotes === '') {
            throw ValidationException::withMessages([
                'review_notes' => 'A reason is required when returning an assessment.',
            ]);
        }

        $assessment = $this->campaignRepository->findCampaignAssessment($assessmentId);

        if ($assessment === null) {
            throw (new ModelNotFoundException)->setModel(CampaignAssessment::class, [$assessmentId]);
        }

        $assignment = $this->campaignRepository->findCampaignAssignment(
            (int) $assessment->campaign_assignment_id
        );

        if ($assignment === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignAssignment::class,
                [$assessment->campaign_assignment_id]
            );
        }

        $scope = $this->campaignRepository->findCampaignWard((int) $assignment->campaign_ward_id);

        if ($scope === null) {
            throw (new ModelNotFoundException)->setModel(CampaignWard::class, [$assignment->campaign_ward_id]);
        }

        return DB::transaction(function () use (
            $assessmentId,
            $assignment,
            $scope,
            $validated,
            $reviewNotes,
            $admin
        ): CampaignAssessment {
            $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
            $this->assertCampaignNotClosedOrCancelled($campaign);
            $this->campaignRepository->lockCampaignAssignment(
                (int) $assignment->campaign_assignment_id
            );
            $assessment = $this->campaignRepository->lockCampaignAssessment($assessmentId);

            if (
                $this->statusKey($assessment->status) !== 'submitted'
                || ! $this->campaignRepository->isLatestAssessmentRevision($assessment)
            ) {
                throw ValidationException::withMessages([
                    'assessment' => 'Only the latest Submitted assessment revision can be reviewed.',
                ]);
            }

            $this->assertAssessmentEstimatesMatchCampaign($assessment, $scope);

            return $this->campaignRepository->updateCampaignAssessment($assessmentId, [
                'status_value_id' => $this->requiredCampaignStatusId($validated['decision']),
                'reviewed_by_user_id' => $admin->getKey(),
                'reviewed_at' => now(),
                'review_notes' => $reviewNotes !== '' ? $reviewNotes : null,
            ]);
        });
    }

    public function recordCampaignAssessmentWaiver(
        int $campaignWardId,
        int $campaignInterventionId,
        string $reason,
        User $admin
    ): CampaignAssessmentWaiver {
        $this->authorizeCampaignAdministration($admin);
        $reason = $this->validatedRequiredReason($reason, 'reason');
        $scope = $this->campaignRepository->findCampaignWard($campaignWardId);
        $configuration = $this->campaignRepository->findCampaignIntervention(
            $campaignInterventionId
        );

        if ($scope === null) {
            throw (new ModelNotFoundException)->setModel(CampaignWard::class, [$campaignWardId]);
        }

        if ($configuration === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignIntervention::class,
                [$campaignInterventionId]
            );
        }

        return DB::transaction(function () use (
            $campaignWardId,
            $campaignInterventionId,
            $reason,
            $admin,
            $scope

        ): CampaignAssessmentWaiver {
            $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
            $this->assertCampaignNotClosedOrCancelled($campaign);
            $lockedScope = $this->campaignRepository->lockCampaignWard($campaignWardId);
            $lockedConfiguration = $this->campaignRepository->lockCampaignIntervention(
                $campaignInterventionId
            );

            if (
                (int) $lockedScope->campaign_id !== (int) $lockedConfiguration->campaign_id
                || (int) $lockedScope->campaign_id !== (int) $campaign->campaign_id
            ) {
                throw ValidationException::withMessages([
                    'campaign_intervention_id' => 'The Ward and Intervention must belong to the same Campaign.',
                ]);
            }

            if (! $lockedConfiguration->is_active || ! $lockedConfiguration->assessment_required) {
                throw ValidationException::withMessages([
                    'campaign_intervention_id' => 'A waiver applies only to an active Intervention that requires assessment.',
                ]);
            }

            $latest = $this->campaignRepository->lockLatestAssessmentWaiver(
                $campaignWardId,
                $campaignInterventionId
            );

            if ($latest !== null && $latest->decision === 'waive') {
                throw ValidationException::withMessages([
                    'campaign_intervention_id' => 'An active assessment waiver already exists for this Ward and Intervention.',
                ]);
            }

            return $this->campaignRepository->createCampaignAssessmentWaiver([
                'campaign_ward_id' => $campaignWardId,
                'campaign_intervention_id' => $campaignInterventionId,
                'decision' => 'waive',
                'reason' => $reason,
                'recorded_by_user_id' => $admin->getKey(),
                'recorded_at' => now(),
                'supersedes_waiver_id' => $latest?->campaign_assessment_waiver_id,
            ]);
        });
    }

    public function revokeCampaignAssessmentWaiver(
        int $waiverId,
        string $reason,
        User $admin
    ): CampaignAssessmentWaiver {
        $this->authorizeCampaignAdministration($admin);
        $reason = $this->validatedRequiredReason($reason, 'reason');
        $waiver = $this->campaignRepository->findCampaignAssessmentWaiver($waiverId);

        if ($waiver === null) {
            throw (new ModelNotFoundException)->setModel(CampaignAssessmentWaiver::class, [$waiverId]);
        }

        $scope = $this->campaignRepository->findCampaignWard((int) $waiver->campaign_ward_id);
        $configuration = $this->campaignRepository->findCampaignIntervention(
            (int) $waiver->campaign_intervention_id
        );

        if ($scope === null || $configuration === null) {
            throw ValidationException::withMessages([
                'waiver' => 'The waiver no longer has a valid Campaign Ward and Intervention scope.',
            ]);
        }

        if ((int) $scope->campaign_id !== (int) $configuration->campaign_id) {
            throw ValidationException::withMessages([
                'waiver' => 'The waiver Ward and Intervention do not belong to the same Campaign.',
            ]);
        }

        return DB::transaction(function () use (
            $waiverId,
            $reason,
            $admin,
            $waiver,
            $scope
        ): CampaignAssessmentWaiver {
            $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
            $this->assertCampaignNotClosedOrCancelled($campaign);
            $lockedScope = $this->campaignRepository->lockCampaignWard(
                (int) $waiver->campaign_ward_id
            );
            $lockedConfiguration = $this->campaignRepository->lockCampaignIntervention(
                (int) $waiver->campaign_intervention_id
            );

            if ((int) $lockedScope->campaign_id !== (int) $lockedConfiguration->campaign_id) {
                throw ValidationException::withMessages([
                    'waiver' => 'The waiver Ward and Intervention do not belong to the same Campaign.',
                ]);
            }

            $this->campaignRepository->lockCampaignAssessmentWaiver($waiverId);
            $latest = $this->campaignRepository->lockLatestAssessmentWaiver(
                (int) $waiver->campaign_ward_id,
                (int) $waiver->campaign_intervention_id
            );

            if (
                $latest === null
                || (int) $latest->campaign_assessment_waiver_id !== $waiverId
                || $latest->decision !== 'waive'
            ) {
                throw ValidationException::withMessages([
                    'waiver' => 'Only the current active waiver can be revoked.',
                ]);
            }

            return $this->campaignRepository->createCampaignAssessmentWaiver([
                'campaign_ward_id' => $waiver->campaign_ward_id,
                'campaign_intervention_id' => $waiver->campaign_intervention_id,
                'decision' => 'revoke',
                'reason' => $reason,
                'recorded_by_user_id' => $admin->getKey(),
                'recorded_at' => now(),
                'supersedes_waiver_id' => $waiverId,
            ]);
        });
    }

    public function assessmentsForCampaign(int $campaignId, User $admin): Collection
    {
        $this->authorizeCampaignAdministration($admin);

        return $this->campaignRepository->assessmentsForCampaign($campaignId);
    }

    public function assessmentHistoryForAssignment(
        int $assignmentId,
        User $actor
    ): Collection {
        if (ParentPortalAccess::isParentGuardian($actor)) {
            throw new AuthorizationException('Parent accounts cannot access Campaign workflows.');
        }

        if (! $actor->can('manage master data')) {
            $this->authorizeCampaignHealthWorker($actor);
            $assignment = $this->campaignRepository->findCampaignAssignment($assignmentId);

            if ($assignment === null) {
                throw (new ModelNotFoundException)->setModel(CampaignAssignment::class, [$assignmentId]);
            }

            $this->assertWorkerOwnsActiveAssignment($assignment, $actor);
        }

        return $this->campaignRepository->assessmentHistoryForAssignment($assignmentId);
    }

    public function assessmentInterventionEstimates(
        int $assessmentId,
        User $actor
    ): Collection {
        $assessment = $this->campaignRepository->findCampaignAssessment($assessmentId);

        if ($assessment === null) {
            throw (new ModelNotFoundException)->setModel(CampaignAssessment::class, [$assessmentId]);
        }

        $this->assertAssessmentReader($assessment, $actor);

        return $this->campaignRepository->assessmentInterventionEstimates($assessmentId);
    }

    public function assessmentWaiverHistory(
        int $campaignWardId,
        int $campaignInterventionId,
        User $admin
    ): Collection {
        $this->authorizeCampaignAdministration($admin);

        return $this->campaignRepository->assessmentWaiverHistory(
            $campaignWardId,
            $campaignInterventionId
        );
    }

    public function createCampaignPlanVersion(
        int $campaignId,
        array $data,
        User $admin
    ): CampaignPlanApproval {
        $this->authorizeCampaignAdministration($admin);
        $this->rejectUnexpectedFields($data, ['plan_notes']);
        $validated = Validator::make($data, [
            'plan_notes' => ['nullable', 'string'],
        ])->validate();

        try {
            return DB::transaction(function () use ($campaignId, $validated): CampaignPlanApproval {
                $campaign = $this->campaignRepository->lockCampaign($campaignId);
                $this->assertCampaignNotClosedOrCancelled($campaign);
                $latest = $this->campaignRepository->lockLatestPlanForCampaign($campaignId);
                $supersedesId = null;

                if ($latest !== null) {
                    $latestStatus = $this->statusKey($latest->status);

                    if (! in_array($latestStatus, ['approved', 'returned'], true)) {
                        throw ValidationException::withMessages([
                            'plan' => 'A new Plan version can only follow an Approved or Returned version.',
                        ]);
                    }

                    $supersedesId = $latest->campaign_plan_approval_id;
                }

                return $this->campaignRepository->createCampaignPlanApproval([
                    'campaign_id' => $campaignId,
                    'plan_version' => $this->campaignRepository->nextCampaignPlanVersion($campaignId),
                    'status_value_id' => $this->requiredCampaignStatusId('draft'),
                    'plan_notes' => $validated['plan_notes'] ?? null,
                    'supersedes_plan_approval_id' => $supersedesId,
                ]);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception, 'camp_plan_campaign_version_uq')) {
                throw ValidationException::withMessages([
                    'plan' => 'A conflicting Plan version already exists. Retry the operation.',
                ]);
            }

            throw $exception;
        }
    }

    public function createCampaignPlanTarget(
        int $planApprovalId,
        array $data,
        User $admin
    ): CampaignTarget {
        $this->authorizeCampaignAdministration($admin);
        $this->rejectUnexpectedFields($data, [
            'campaign_ward_id',
            'campaign_intervention_id',
            'target_count',
            'source_assessment_intervention_id',
            'source_waiver_id',
            'adjustment_reason',
        ]);
        $validated = $this->validateCampaignTargetInput($data);
        $plan = $this->campaignRepository->findCampaignPlanApproval($planApprovalId);

        if ($plan === null) {
            throw (new ModelNotFoundException)->setModel(CampaignPlanApproval::class, [$planApprovalId]);
        }

        try {
            return DB::transaction(function () use (
                $planApprovalId,
                $validated,
                $plan,
                $admin
            ): CampaignTarget {
                $campaign = $this->campaignRepository->lockCampaign((int) $plan->campaign_id);
                $this->assertCampaignNotClosedOrCancelled($campaign);
                $lockedPlan = $this->campaignRepository->lockCampaignPlanApproval($planApprovalId);

                if ($this->statusKey($lockedPlan->status) !== 'draft') {
                    throw ValidationException::withMessages([
                        'plan' => 'Targets can only be changed on a Draft Plan version.',
                    ]);
                }

                $prepared = $this->validatedCampaignTargetData(
                    (int) $campaign->campaign_id,
                    $validated
                );

                return $this->campaignRepository->createCampaignTarget([
                    ...$prepared,
                    'campaign_plan_approval_id' => $planApprovalId,
                    'created_by_user_id' => $admin->getKey(),
                ]);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception, 'camp_target_plan_scope_uq')) {
                throw ValidationException::withMessages([
                    'campaign_ward_id' => 'This Ward and Intervention already have a target in the Plan version.',
                ]);
            }

            throw $exception;
        }
    }

    public function updateCampaignPlanTarget(
        int $targetId,
        array $data,
        User $admin
    ): CampaignTarget {
        $this->authorizeCampaignAdministration($admin);
        $this->rejectUnexpectedFields($data, [
            'campaign_ward_id',
            'campaign_intervention_id',
            'target_count',
            'source_assessment_intervention_id',
            'source_waiver_id',
            'adjustment_reason',
        ]);
        $validated = $this->validateCampaignTargetInput($data);
        $target = $this->campaignRepository->findCampaignTarget($targetId);

        if ($target === null) {
            throw (new ModelNotFoundException)->setModel(CampaignTarget::class, [$targetId]);
        }

        $plan = $this->campaignRepository->findCampaignPlanApproval(
            (int) $target->campaign_plan_approval_id
        );

        if ($plan === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignPlanApproval::class,
                [$target->campaign_plan_approval_id]
            );
        }

        try {
            return DB::transaction(function () use (
                $targetId,
                $target,
                $plan,
                $validated
            ): CampaignTarget {
                $campaign = $this->campaignRepository->lockCampaign((int) $plan->campaign_id);
                $this->assertCampaignNotClosedOrCancelled($campaign);
                $lockedPlan = $this->campaignRepository->lockCampaignPlanApproval(
                    (int) $target->campaign_plan_approval_id
                );
                $this->campaignRepository->lockCampaignTarget($targetId);

                if ($this->statusKey($lockedPlan->status) !== 'draft') {
                    throw ValidationException::withMessages([
                        'plan' => 'Targets can only be changed on a Draft Plan version.',
                    ]);
                }

                $prepared = $this->validatedCampaignTargetData(
                    (int) $campaign->campaign_id,
                    $validated
                );

                return $this->campaignRepository->updateCampaignTarget($targetId, $prepared);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception, 'camp_target_plan_scope_uq')) {
                throw ValidationException::withMessages([
                    'campaign_ward_id' => 'This Ward and Intervention already have a target in the Plan version.',
                ]);
            }

            throw $exception;
        }
    }

    public function removeCampaignPlanTarget(int $targetId, User $admin): bool
    {
        $this->authorizeCampaignAdministration($admin);
        $target = $this->campaignRepository->findCampaignTarget($targetId);

        if ($target === null) {
            throw (new ModelNotFoundException)->setModel(CampaignTarget::class, [$targetId]);
        }

        $plan = $this->campaignRepository->findCampaignPlanApproval(
            (int) $target->campaign_plan_approval_id
        );

        if ($plan === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignPlanApproval::class,
                [$target->campaign_plan_approval_id]
            );
        }

        return DB::transaction(function () use ($targetId, $target, $plan): bool {
            $campaign = $this->campaignRepository->lockCampaign((int) $plan->campaign_id);
            $this->assertCampaignNotClosedOrCancelled($campaign);
            $lockedPlan = $this->campaignRepository->lockCampaignPlanApproval(
                (int) $target->campaign_plan_approval_id
            );
            $this->campaignRepository->lockCampaignTarget($targetId);

            if ($this->statusKey($lockedPlan->status) !== 'draft') {
                throw ValidationException::withMessages([
                    'plan' => 'Targets can only be changed on a Draft Plan version.',
                ]);
            }

            return $this->campaignRepository->deleteCampaignTarget($targetId);
        });
    }

    public function submitCampaignPlan(int $planApprovalId, User $admin): CampaignPlanApproval
    {
        $this->authorizeCampaignAdministration($admin);
        $plan = $this->campaignRepository->findCampaignPlanApproval($planApprovalId);

        if ($plan === null) {
            throw (new ModelNotFoundException)->setModel(CampaignPlanApproval::class, [$planApprovalId]);
        }

        return DB::transaction(function () use ($planApprovalId, $plan, $admin): CampaignPlanApproval {
            $campaign = $this->campaignRepository->lockCampaign((int) $plan->campaign_id);
            $this->assertCampaignNotClosedOrCancelled($campaign);
            $lockedPlan = $this->campaignRepository->lockCampaignPlanApproval($planApprovalId);

            if ($this->statusKey($lockedPlan->status) !== 'draft') {
                throw ValidationException::withMessages([
                    'plan' => 'Only a Draft Plan version can be submitted.',
                ]);
            }

            foreach ($this->campaignRepository->targetsForPlanVersion($planApprovalId) as $target) {
                $this->assertCampaignTargetSourceIsValid($target, $lockedPlan);
            }

            return $this->campaignRepository->updateCampaignPlanApproval($planApprovalId, [
                'status_value_id' => $this->requiredCampaignStatusId('submitted'),
                'submitted_by_user_id' => $admin->getKey(),
                'submitted_at' => now(),
            ]);
        });
    }

    public function reviewCampaignPlan(
        int $planApprovalId,
        string $decision,
        ?string $reviewNotes,
        User $admin
    ): CampaignPlanApproval {
        $this->authorizeCampaignReviewer($admin);
        $validated = Validator::make([
            'decision' => $decision,
            'review_notes' => $reviewNotes,
        ], [
            'decision' => ['required', Rule::in(['approved', 'returned'])],
            'review_notes' => ['nullable', 'string'],
        ])->validate();
        $reviewNotes = trim((string) ($validated['review_notes'] ?? ''));

        if ($validated['decision'] === 'returned' && $reviewNotes === '') {
            throw ValidationException::withMessages([
                'review_notes' => 'A reason is required when returning a Plan.',
            ]);
        }

        $plan = $this->campaignRepository->findCampaignPlanApproval($planApprovalId);

        if ($plan === null) {
            throw (new ModelNotFoundException)->setModel(CampaignPlanApproval::class, [$planApprovalId]);
        }

        return DB::transaction(function () use (
            $planApprovalId,
            $plan,
            $validated,
            $reviewNotes,
            $admin
        ): CampaignPlanApproval {
            $campaign = $this->campaignRepository->lockCampaign((int) $plan->campaign_id);
            $this->assertCampaignNotClosedOrCancelled($campaign);
            $lockedPlan = $this->campaignRepository->lockCampaignPlanApproval($planApprovalId);

            if ($this->statusKey($lockedPlan->status) !== 'submitted') {
                throw ValidationException::withMessages([
                    'plan' => 'Only a Submitted Plan version can be reviewed.',
                ]);
            }

            if ($validated['decision'] === 'approved') {
                foreach ($this->campaignRepository->targetsForPlanVersion($planApprovalId) as $target) {
                    $this->assertCampaignTargetSourceIsValid(
                        $target,
                        $lockedPlan
                    );
                }
            }

            return $this->campaignRepository->updateCampaignPlanApproval($planApprovalId, [
                'status_value_id' => $this->requiredCampaignStatusId($validated['decision']),
                'reviewed_by_user_id' => $admin->getKey(),
                'reviewed_at' => now(),
                'review_notes' => $reviewNotes !== '' ? $reviewNotes : null,
            ]);
        });
    }

    public function planApprovals(int $campaignId, User $admin): Collection
    {
        $this->authorizeCampaignAdministration($admin);

        return $this->campaignRepository->planApprovals($campaignId);
    }

    public function targetsForPlanVersion(int $planApprovalId, User $admin): Collection
    {
        $this->authorizeCampaignAdministration($admin);

        return $this->campaignRepository->targetsForPlanVersion($planApprovalId);
    }

    public function effectiveApprovedPlan(
        int $campaignId,
        User $admin
    ): ?CampaignPlanApproval {
        $this->authorizeCampaignAdministration($admin);

        return $this->campaignRepository->effectiveApprovedPlan($campaignId);
    }

    public function activitiesForCampaign(int $campaignId, array $filters = []): Collection
    {
        return $this->campaignRepository->activitiesForCampaign($campaignId, $filters);
    }

    public function recordCampaignActivity(
        int $assignmentId,
        array $data,
        User $worker
    ): CampaignActivity {
        $this->authorizeCampaignHealthWorker($worker);
        $recordingType = $data['recording_type'] ?? null;

        if (! in_array($recordingType, ['individual', 'aggregate'], true)) {
            throw ValidationException::withMessages([
                'recording_type' => 'Choose an individual or aggregate recording mode.',
            ]);
        }

        $allowedFields = [
            'recording_type',
            'campaign_intervention_id',
            'activity_notes',
        ];
        $rules = [
            'recording_type' => ['required', Rule::in(['individual', 'aggregate'])],
            'campaign_intervention_id' => ['required', 'integer', 'min:1'],
            'activity_notes' => ['nullable', 'string'],
        ];

        if ($recordingType === 'individual') {
            $allowedFields = array_merge($allowedFields, [
                'outcome_key',
                'participant_ref',
            ]);
            $rules = array_merge($rules, [
                'outcome_key' => ['required', 'string', 'max:100'],
                'participant_ref' => ['nullable', 'string', 'max:100'],
            ]);
        } else {
            $allowedFields = array_merge($allowedFields, [
                'metric_key',
                'category',
                'unit',
                'quantity',
            ]);
            $rules = array_merge($rules, [
                'metric_key' => ['required', 'string', 'max:100'],
                'category' => ['nullable', 'string', 'max:100'],
                'unit' => ['nullable', 'string', 'max:50'],
                'quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
            ]);
        }

        $this->rejectUnexpectedFields($data, $allowedFields);
        $validated = Validator::make($data, $rules)->validate();

        return DB::transaction(function () use (
            $assignmentId,
            $validated,
            $recordingType,
            $worker
        ): CampaignActivity {
            $target = $this->lockCampaignActivityTarget(
                $assignmentId,
                (int) $validated['campaign_intervention_id'],
                $recordingType,
                $worker
            );
            $recordedAt = now();
            $activity = $this->campaignRepository->createCampaignActivity([
                'campaign_assignment_id' => $assignmentId,
                'campaign_intervention_id' => (int) $validated['campaign_intervention_id'],
                'campaign_target_id' => (int) $target->campaign_target_id,
                'status_value_id' => $this->requiredCampaignStatusId('submitted'),
                'activity_at' => $recordedAt,
                'activity_notes' => $validated['activity_notes'] ?? null,
                'recorded_by_user_id' => $worker->getKey(),
                'submitted_at' => $recordedAt,
            ]);

            if ($recordingType === 'individual') {
                $campaignId = (int) $target->campaignWard->campaign_id;
                $participantReference = $validated['participant_ref'] ?? null;

                if ($participantReference === null) {
                    $participantReference = $this->generateParticipantReference($campaignId);
                } elseif (! $this->campaignRepository->participantReferenceExistsInCampaign(
                    $campaignId,
                    $participantReference
                )) {
                    throw ValidationException::withMessages([
                        'participant_ref' => 'Choose a Participant Reference already used in this Campaign.',
                    ]);
                }

                $this->campaignRepository->createCampaignIndividualRecord([
                    'campaign_activity_id' => $activity->campaign_activity_id,
                    'recorded_at' => $recordedAt,
                    'outcome_key' => $validated['outcome_key'],
                    'participant_ref' => $participantReference,
                ]);

                return $activity->load('individualRecords');
            }

            $this->campaignRepository->createCampaignAggregateTally([
                'campaign_activity_id' => $activity->campaign_activity_id,
                'metric_key' => $validated['metric_key'],
                'category' => $validated['category'] ?? '',
                'unit' => $validated['unit'] ?? '',
                'quantity' => (int) $validated['quantity'],
                'tallied_at' => $recordedAt,
            ]);

            return $activity->load('aggregateTallies');
        });
    }

    public function individualRecordsForActivity(int $activityId): Collection
    {
        return $this->campaignRepository->individualRecordsForActivity($activityId);
    }

    public function aggregateTalliesForActivity(int $activityId): Collection
    {
        return $this->campaignRepository->aggregateTalliesForActivity($activityId);
    }

    public function reportsForAssignment(int $assignmentId): Collection
    {
        return $this->campaignRepository->reportsForAssignment($assignmentId);
    }

    public function reportRevisions(int $reportId): Collection
    {
        return $this->campaignRepository->reportRevisions($reportId);
    }

    public function createCampaignResourceAllocation(
        array $data,
        User $admin
    ): CampaignResourceAllocation {
        $this->authorizeCampaignAdministration($admin);
        $this->rejectUnexpectedFields($data, [
            'campaign_ward_id',
            'campaign_intervention_id',
            'campaign_resource_id',
            'planned_quantity',
            'revision_reason',
        ]);
        $validated = $this->validateResourceAllocationInput($data);
        $scope = $this->campaignRepository->findCampaignWard(
            (int) $validated['campaign_ward_id']
        );

        if ($scope === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignWard::class,
                [$validated['campaign_ward_id']]
            );
        }

        try {
            return DB::transaction(function () use ($validated, $scope): CampaignResourceAllocation {
                $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
                $this->assertCampaignAllocationWindow($campaign);
                $this->assertCampaignAllocationScopeIsValid(
                    (int) $campaign->campaign_id,
                    (int) $validated['campaign_ward_id'],
                    (int) $validated['campaign_intervention_id'],
                    (int) $validated['campaign_resource_id']
                );

                $latest = $this->campaignRepository->latestCampaignResourceAllocationForScope(
                    (int) $validated['campaign_ward_id'],
                    (int) $validated['campaign_intervention_id'],
                    (int) $validated['campaign_resource_id'],
                    true
                );
                $revisionReason = trim((string) ($validated['revision_reason'] ?? ''));
                $supersedesId = null;
                $version = 1;

                if ($latest !== null) {
                    if (! in_array($this->statusKey($latest->status), ['approved', 'returned'], true)) {
                        throw ValidationException::withMessages([
                            'allocation' => 'A new Allocation version can only follow an Approved or Returned version.',
                        ]);
                    }

                    if ($revisionReason === '') {
                        throw ValidationException::withMessages([
                            'revision_reason' => 'A reason is required when creating a new Allocation version.',
                        ]);
                    }

                    $version = $this->campaignRepository->nextCampaignResourceAllocationVersion(
                        (int) $validated['campaign_ward_id'],
                        (int) $validated['campaign_intervention_id'],
                        (int) $validated['campaign_resource_id']
                    );
                    $supersedesId = (int) $latest->campaign_resource_allocation_id;
                } elseif ($revisionReason !== '') {
                    throw ValidationException::withMessages([
                        'revision_reason' => 'A revision reason is valid only when creating a new Allocation version.',
                    ]);
                }

                $target = $this->campaignRepository->effectiveCampaignTarget(
                    (int) $validated['campaign_ward_id'],
                    (int) $validated['campaign_intervention_id']
                );

                if ($target === null) {
                    throw ValidationException::withMessages([
                        'campaign_intervention_id' => 'An Allocation requires a target in the current effective approved Campaign Plan.',
                    ]);
                }

                return $this->campaignRepository->createCampaignResourceAllocation([
                    'campaign_ward_id' => (int) $validated['campaign_ward_id'],
                    'campaign_intervention_id' => (int) $validated['campaign_intervention_id'],
                    'campaign_resource_id' => (int) $validated['campaign_resource_id'],
                    'campaign_target_id' => (int) $target->campaign_target_id,
                    'allocation_version' => $version,
                    'status_value_id' => $this->requiredCampaignStatusId('draft'),
                    'planned_quantity' => (int) $validated['planned_quantity'],
                    'required_before_start_quantity' => 0,
                    'revision_reason' => $latest === null ? null : $revisionReason,
                    'supersedes_allocation_id' => $supersedesId,
                ]);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception, 'camp_alloc_scope_resource_ver_uq')) {
                throw ValidationException::withMessages([
                    'allocation' => 'A conflicting Allocation version exists. Retry the operation.',
                ]);
            }

            throw $exception;
        }
    }

    public function updateDraftCampaignResourceAllocation(
        int $allocationId,
        array $data,
        User $admin
    ): CampaignResourceAllocation {
        $this->authorizeCampaignAdministration($admin);
        $this->rejectUnexpectedFields($data, ['planned_quantity']);
        $validated = Validator::make($data, [
            'planned_quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ])->validate();
        $allocation = $this->campaignRepository->findCampaignResourceAllocation($allocationId);

        if ($allocation === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignResourceAllocation::class,
                [$allocationId]
            );
        }

        $scope = $this->campaignRepository->findCampaignWard(
            (int) $allocation->campaign_ward_id
        );

        if ($scope === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignWard::class,
                [$allocation->campaign_ward_id]
            );
        }

        return DB::transaction(function () use (
            $allocationId,
            $scope,
            $validated
        ): CampaignResourceAllocation {
            $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
            $this->assertCampaignAllocationWindow($campaign);
            $locked = $this->campaignRepository->lockCampaignResourceAllocation($allocationId);

            if ($this->statusKey($locked->status) !== 'draft') {
                throw ValidationException::withMessages([
                    'allocation' => 'Only a Draft Allocation can be edited.',
                ]);
            }

            $target = $this->assertCampaignAllocationScopeIsValid(
                (int) $campaign->campaign_id,
                (int) $locked->campaign_ward_id,
                (int) $locked->campaign_intervention_id,
                (int) $locked->campaign_resource_id
            );

            return $this->campaignRepository->updateCampaignResourceAllocation(
                $allocationId,
                [
                    'planned_quantity' => (int) $validated['planned_quantity'],
                    'campaign_target_id' => (int) $target->campaign_target_id,
                ]
            );
        });
    }

    public function submitCampaignResourceAllocation(
        int $allocationId,
        User $admin
    ): CampaignResourceAllocation {
        $this->authorizeCampaignAdministration($admin);
        $allocation = $this->campaignRepository->findCampaignResourceAllocation($allocationId);

        if ($allocation === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignResourceAllocation::class,
                [$allocationId]
            );
        }

        $scope = $this->campaignRepository->findCampaignWard(
            (int) $allocation->campaign_ward_id
        );

        if ($scope === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignWard::class,
                [$allocation->campaign_ward_id]
            );
        }

        return DB::transaction(function () use (
            $allocationId,
            $scope,
            $admin
        ): CampaignResourceAllocation {
            $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
            $this->assertCampaignAllocationWindow($campaign);
            $locked = $this->campaignRepository->lockCampaignResourceAllocation($allocationId);
            $latest = $this->campaignRepository->latestCampaignResourceAllocationForScope(
                (int) $locked->campaign_ward_id,
                (int) $locked->campaign_intervention_id,
                (int) $locked->campaign_resource_id,
                true
            );

            if (
                $this->statusKey($locked->status) !== 'draft'
                || $latest === null
                || (int) $latest->campaign_resource_allocation_id !== $allocationId
            ) {
                throw ValidationException::withMessages([
                    'allocation' => 'Only the latest Draft Allocation version can be submitted.',
                ]);
            }

            $target = $this->assertCampaignAllocationScopeIsValid(
                (int) $campaign->campaign_id,
                (int) $locked->campaign_ward_id,
                (int) $locked->campaign_intervention_id,
                (int) $locked->campaign_resource_id,
                (int) $locked->campaign_target_id
            );

            return $this->campaignRepository->updateCampaignResourceAllocation(
                $allocationId,
                [
                    'campaign_target_id' => (int) $target->campaign_target_id,
                    'status_value_id' => $this->requiredCampaignStatusId('submitted'),
                    'submitted_by_user_id' => $admin->getKey(),
                    'submitted_at' => now(),
                ]
            );
        });
    }

    public function reviewCampaignResourceAllocation(
        int $allocationId,
        string $decision,
        ?int $approvedQuantity,
        ?int $requiredBeforeStartQuantity,
        ?string $reviewNotes,
        User $admin
    ): CampaignResourceAllocation {
        $this->authorizeCampaignReviewer($admin);
        $validated = Validator::make([
            'decision' => $decision,
            'approved_quantity' => $approvedQuantity,
            'required_before_start_quantity' => $requiredBeforeStartQuantity,
            'review_notes' => $reviewNotes,
        ], [
            'decision' => ['required', Rule::in(['approved', 'returned'])],
            'approved_quantity' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'required_before_start_quantity' => [
                'nullable',
                'integer',
                'min:0',
                'max:4294967295',
            ],
            'review_notes' => ['nullable', 'string'],
        ])->validate();
        $reviewNotes = trim((string) ($validated['review_notes'] ?? ''));

        if ($validated['decision'] === 'returned' && $reviewNotes === '') {
            throw ValidationException::withMessages([
                'review_notes' => 'A reason is required when returning an Allocation.',
            ]);
        }

        if (
            $validated['decision'] === 'approved'
            && $validated['approved_quantity'] === null
        ) {
            throw ValidationException::withMessages([
                'approved_quantity' => 'An approved quantity is required to approve an Allocation.',
            ]);
        }

        if (
            $validated['decision'] === 'returned'
            && (
                $validated['approved_quantity'] !== null
                || $validated['required_before_start_quantity'] !== null
            )
        ) {
            throw ValidationException::withMessages([
                'approved_quantity' => 'Approval quantities can only be supplied when approving an Allocation.',
            ]);
        }

        $allocation = $this->campaignRepository->findCampaignResourceAllocation($allocationId);

        if ($allocation === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignResourceAllocation::class,
                [$allocationId]
            );
        }

        $scope = $this->campaignRepository->findCampaignWard(
            (int) $allocation->campaign_ward_id
        );

        if ($scope === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignWard::class,
                [$allocation->campaign_ward_id]
            );
        }

        return DB::transaction(function () use (
            $allocationId,
            $scope,
            $validated,
            $reviewNotes,
            $admin
        ): CampaignResourceAllocation {
            $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
            $this->assertCampaignAllocationWindow($campaign);
            $locked = $this->campaignRepository->lockCampaignResourceAllocation($allocationId);
            $latest = $this->campaignRepository->latestCampaignResourceAllocationForScope(
                (int) $locked->campaign_ward_id,
                (int) $locked->campaign_intervention_id,
                (int) $locked->campaign_resource_id,
                true
            );

            if (
                $this->statusKey($locked->status) !== 'submitted'
                || $latest === null
                || (int) $latest->campaign_resource_allocation_id !== $allocationId
            ) {
                throw ValidationException::withMessages([
                    'allocation' => 'Only the latest Submitted Allocation can be reviewed.',
                ]);
            }

            $update = [
                'status_value_id' => $this->requiredCampaignStatusId(
                    $validated['decision']
                ),
                'reviewed_by_user_id' => $admin->getKey(),
                'reviewed_at' => now(),
                'review_notes' => $reviewNotes !== '' ? $reviewNotes : null,
            ];

            if ($validated['decision'] === 'approved') {
                $this->assertCampaignAllocationScopeIsValid(
                    (int) $campaign->campaign_id,
                    (int) $locked->campaign_ward_id,
                    (int) $locked->campaign_intervention_id,
                    (int) $locked->campaign_resource_id,
                    (int) $locked->campaign_target_id
                );
                $approvedQuantity = (int) $validated['approved_quantity'];
                $requiredBeforeStartQuantity = (int) (
                    $validated['required_before_start_quantity'] ?? 0
                );

                if ($approvedQuantity > (int) $locked->planned_quantity) {
                    throw ValidationException::withMessages([
                        'approved_quantity' => 'Approved quantity cannot exceed the planned quantity.',
                    ]);
                }

                if ($requiredBeforeStartQuantity > $approvedQuantity) {
                    throw ValidationException::withMessages([
                        'required_before_start_quantity' => 'The required quantity before start cannot exceed the approved quantity.',
                    ]);
                }

                $update['approved_quantity'] = $approvedQuantity;
                $update['required_before_start_quantity'] = $requiredBeforeStartQuantity;
            } else {
                $update['approved_quantity'] = null;
                $update['required_before_start_quantity'] = 0;
            }

            return $this->campaignRepository->updateCampaignResourceAllocation(
                $allocationId,
                $update
            );
        });
    }

    public function findCampaignResourceAllocation(
        int $allocationId,
        User $admin
    ): ?CampaignResourceAllocation {
        $this->authorizeCampaignAdministration($admin);

        return $this->campaignRepository->findCampaignResourceAllocation($allocationId);
    }

    public function resourceAllocationsForCampaign(
        int $campaignId,
        User $admin
    ): Collection {
        $this->authorizeCampaignAdministration($admin);

        return $this->campaignRepository->resourceAllocationsForCampaign($campaignId);
    }

    public function allocationVersions(
        int $allocationId,
        User $admin
    ): Collection {
        $this->authorizeCampaignAdministration($admin);

        return $this->campaignRepository->allocationVersions($allocationId);
    }

    public function effectiveCampaignResourceAllocation(
        int $campaignWardId,
        int $campaignInterventionId,
        int $resourceId,
        User $admin
    ): ?CampaignResourceAllocation {
        $this->authorizeCampaignAdministration($admin);
        $allocation = $this->campaignRepository->effectiveCampaignResourceAllocationForScope(
            $campaignWardId,
            $campaignInterventionId,
            $resourceId
        );

        if ($allocation === null) {
            return null;
        }

        $target = $this->campaignRepository->effectiveCampaignTarget(
            $campaignWardId,
            $campaignInterventionId
        );

        return $target !== null
            && (int) $target->campaign_target_id === (int) $allocation->campaign_target_id
                ? $allocation
                : null;
    }

    public function remainingDispatchQuantityForAllocation(
        int $allocationId,
        User $admin
    ): int {
        $this->authorizeCampaignAdministration($admin);
        $allocation = $this->campaignRepository->findCampaignResourceAllocation($allocationId);

        if ($allocation === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignResourceAllocation::class,
                [$allocationId]
            );
        }

        return $this->remainingDispatchQuantityForAllocationSeries($allocation);
    }

    public function assertCampaignAllocationAuthorizesDispatch(
        int $allocationId,
        User $admin
    ): CampaignResourceAllocation {
        $this->authorizeCampaignAdministration($admin);
        $allocation = $this->campaignRepository->findCampaignResourceAllocation($allocationId);

        if ($allocation === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignResourceAllocation::class,
                [$allocationId]
            );
        }

        $scope = $this->campaignRepository->findCampaignWard(
            (int) $allocation->campaign_ward_id
        );

        if ($scope === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignWard::class,
                [$allocation->campaign_ward_id]
            );
        }

        return DB::transaction(function () use ($allocationId, $allocation, $scope): CampaignResourceAllocation {
            $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
            $this->assertCampaignNotClosedOrCancelled($campaign);
            $effective = $this->campaignRepository->effectiveCampaignResourceAllocationForScope(
                (int) $allocation->campaign_ward_id,
                (int) $allocation->campaign_intervention_id,
                (int) $allocation->campaign_resource_id
            );

            if (
                $effective === null
                || (int) $effective->campaign_resource_allocation_id !== $allocationId
                || $this->statusKey($effective->status) !== 'approved'
            ) {
                throw ValidationException::withMessages([
                    'allocation' => 'Only the current effective Approved Allocation can authorize dispatch.',
                ]);
            }

            $target = $this->assertCampaignAllocationScopeIsValid(
                (int) $campaign->campaign_id,
                (int) $effective->campaign_ward_id,
                (int) $effective->campaign_intervention_id,
                (int) $effective->campaign_resource_id,
                (int) $effective->campaign_target_id
            );
            $this->campaignRepository->lockCampaignTarget((int) $target->campaign_target_id);

            if (
                $effective->approved_quantity === null
                || $effective->required_before_start_quantity > $effective->approved_quantity
            ) {
                throw ValidationException::withMessages([
                    'allocation' => 'The Allocation does not satisfy its approved quantity requirements.',
                ]);
            }

            if ($this->remainingDispatchQuantityForAllocationSeries($effective) <= 0) {
                throw ValidationException::withMessages([
                    'allocation' => 'The Allocation has no remaining dispatch authorization.',
                ]);
            }

            return $effective;
        });
    }

    public function resourceMovementsForAllocation(int $allocationId): Collection
    {
        return $this->campaignRepository->resourceMovementsForAllocation($allocationId);
    }

    public function resourceMovementHistoryForAllocation(int $allocationId): Collection
    {
        return $this->campaignRepository->resourceMovementHistoryForAllocation($allocationId);
    }

    private function authorizeCampaignHealthWorker(User $worker): void
    {
        if (! $this->campaignRepository->isActiveHealthWorker((int) $worker->getKey())) {
            throw new AuthorizationException('An active Health Worker account is required.');
        }
    }

    private function lockCampaignActivityTarget(
        int $assignmentId,
        int $campaignInterventionId,
        string $recordingType,
        User $worker
    ): CampaignTarget {
        $assignment = $this->campaignRepository->findActiveAssignmentForWorker(
            $assignmentId,
            (int) $worker->getKey()
        );

        if ($assignment === null) {
            throw new AuthorizationException(
                'Campaign activities require your own active Campaign Assignment.'
            );
        }

        $scope = $this->campaignRepository->findCampaignWard(
            (int) $assignment->campaign_ward_id
        );

        if ($scope === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignWard::class,
                [$assignment->campaign_ward_id]
            );
        }

        $campaign = $this->campaignRepository->lockCampaign((int) $scope->campaign_id);
        $lockedAssignment = $this->campaignRepository->lockCampaignAssignment($assignmentId);
        $this->assertWorkerOwnsActiveAssignment($lockedAssignment, $worker);
        $lockedScope = $this->campaignRepository->lockCampaignWard(
            (int) $lockedAssignment->campaign_ward_id
        );

        if ((int) $lockedScope->campaign_id !== (int) $campaign->campaign_id) {
            throw ValidationException::withMessages([
                'assignment' => 'The active Assignment no longer belongs to this Campaign.',
            ]);
        }

        if ($this->campaignStatusKey($campaign) !== 'active') {
            throw ValidationException::withMessages([
                'campaign' => 'Campaign activities can be recorded only while the Campaign is Active.',
            ]);
        }

        $configuration = $this->campaignRepository->lockCampaignIntervention(
            $campaignInterventionId
        );

        if (
            (int) $configuration->campaign_id !== (int) $campaign->campaign_id
            || ! $configuration->is_active
            || $configuration->recording_mode !== $recordingType
        ) {
            throw ValidationException::withMessages([
                'campaign_intervention_id' => 'Choose an active Campaign Intervention configured for this recording mode.',
            ]);
        }

        $target = $this->campaignRepository->effectiveCampaignTarget(
            (int) $lockedScope->campaign_ward_id,
            $campaignInterventionId
        );

        if ($target === null) {
            throw ValidationException::withMessages([
                'campaign_intervention_id' => 'Recording requires a target in the current approved Campaign Plan for this Ward.',
            ]);
        }

        return $target;
    }

    private function generateParticipantReference(int $campaignId): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $reference = 'P-'.Str::upper((string) Str::ulid());

            if (! $this->campaignRepository->participantReferenceExistsInCampaign(
                $campaignId,
                $reference
            )) {
                return $reference;
            }
        }

        throw new RuntimeException('Unable to generate a unique Campaign Participant Reference.');
    }

    private function assertWorkerOwnsActiveAssignment(
        CampaignAssignment $assignment,
        User $worker
    ): void {
        $this->authorizeCampaignHealthWorker($worker);

        if (
            (int) $assignment->health_worker_id !== (int) $worker->getKey()
            || $assignment->ended_at !== null
            || $this->statusKey($assignment->status) !== 'active'
        ) {
            throw new AuthorizationException(
                'Campaign assessments require your own active Campaign Assignment.'
            );
        }
    }

    private function requiredCampaignStatusId(string $statusKey): int
    {
        $statusId = $this->campaignRepository->campaignStatusId($statusKey);

        if ($statusId === null) {
            throw ValidationException::withMessages([
                'status_value_id' => "The '{$statusKey}' status is missing from the general status category.",
            ]);
        }

        return $statusId;
    }

    private function validateAssessmentEstimateInput(array $estimates): array
    {
        foreach ($estimates as $index => $estimate) {
            if (! is_array($estimate)) {
                throw ValidationException::withMessages([
                    "estimates.{$index}" => 'Each assessment estimate must be an object.',
                ]);
            }

            $unexpected = array_diff(array_keys($estimate), [
                'campaign_intervention_id',
                'estimated_target_count',
                'findings',
                'risk_details',
            ]);

            if ($unexpected !== []) {
                $field = (string) reset($unexpected);

                throw ValidationException::withMessages([
                    "estimates.{$index}.{$field}" => 'This estimate field is not supported.',
                ]);
            }
        }

        return Validator::make(['estimates' => $estimates], [
            'estimates' => ['present', 'array'],
            'estimates.*.campaign_intervention_id' => [
                'required',
                'integer',
                'min:1',
                'distinct',
            ],
            'estimates.*.estimated_target_count' => [
                'required',
                'integer',
                'min:0',
                'max:4294967295',
            ],
            'estimates.*.findings' => ['nullable', 'string'],
            'estimates.*.risk_details' => ['nullable', 'string'],
        ])->validate()['estimates'];
    }

    private function assertAssessmentEstimatesMatchCampaign(
        CampaignAssessment $assessment,
        CampaignWard $scope
    ): void {
        $seen = [];

        foreach ($this->campaignRepository->assessmentInterventionEstimates(
            (int) $assessment->campaign_assessment_id
        ) as $estimate) {
            $configurationId = (int) $estimate->campaign_intervention_id;
            $configuration = $this->campaignRepository->findCampaignIntervention(
                $configurationId
            );

            if (
                $configuration === null
                || (int) $configuration->campaign_id !== (int) $scope->campaign_id
                || isset($seen[$configurationId])
                || (int) $estimate->estimated_target_count < 0
            ) {
                throw ValidationException::withMessages([
                    'assessment' => 'An assessment estimate does not match a unique Intervention in its Campaign.',
                ]);
            }

            $seen[$configurationId] = true;
        }

        $missingRequired = array_diff(
            $this->campaignRepository->requiredAssessmentCampaignInterventionIds(
                (int) $scope->campaign_id
            ),
            array_keys($seen)
        );

        if ($missingRequired !== []) {
            throw ValidationException::withMessages([
                'assessment' => 'Estimates are required for every active Campaign Intervention marked as requiring assessment.',
            ]);
        }
    }

    private function validateCampaignTargetInput(array $data): array
    {
        $validated = Validator::make($data, [
            'campaign_ward_id' => ['required', 'integer', 'min:1'],
            'campaign_intervention_id' => ['required', 'integer', 'min:1'],
            'target_count' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'source_assessment_intervention_id' => ['nullable', 'integer', 'min:1'],
            'source_waiver_id' => ['nullable', 'integer', 'min:1'],
            'adjustment_reason' => ['nullable', 'string'],
        ])->validate();
        $hasAssessment = ($validated['source_assessment_intervention_id'] ?? null) !== null;
        $hasWaiver = ($validated['source_waiver_id'] ?? null) !== null;

        if ($hasAssessment === $hasWaiver) {
            throw ValidationException::withMessages([
                'source_assessment_intervention_id' => 'Specify exactly one approved assessment estimate or valid waiver as the target source.',
            ]);
        }

        $validated['adjustment_reason'] = trim(
            (string) ($validated['adjustment_reason'] ?? '')
        ) ?: null;

        return $validated;
    }

    private function validateResourceAllocationInput(array $data): array
    {
        return Validator::make($data, [
            'campaign_ward_id' => ['required', 'integer', 'min:1'],
            'campaign_intervention_id' => ['required', 'integer', 'min:1'],
            'campaign_resource_id' => ['required', 'integer', 'min:1'],
            'planned_quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
            'revision_reason' => ['nullable', 'string'],
        ])->validate();
    }

    private function assertCampaignAllocationScopeIsValid(
        int $campaignId,
        int $campaignWardId,
        int $campaignInterventionId,
        int $resourceId,
        ?int $expectedTargetId = null
    ): CampaignTarget {
        $scope = $this->campaignRepository->lockCampaignWard($campaignWardId);
        $configuration = $this->campaignRepository->lockCampaignIntervention(
            $campaignInterventionId
        );
        $resource = $this->campaignRepository->lockCampaignResource($resourceId);

        if (
            (int) $scope->campaign_id !== $campaignId
            || (int) $configuration->campaign_id !== $campaignId
            || ! $configuration->is_active
            || ! $configuration->resource_required
            || ! $resource->is_active
        ) {
            throw ValidationException::withMessages([
                'campaign_intervention_id' => 'Choose an active resource-required Intervention and active Resource for a Ward in this Campaign.',
            ]);
        }

        $target = $this->campaignRepository->effectiveCampaignTarget(
            $campaignWardId,
            $campaignInterventionId
        );

        if (
            $target === null
            || ($expectedTargetId !== null
                && (int) $target->campaign_target_id !== $expectedTargetId)
        ) {
            throw ValidationException::withMessages([
                'campaign_target_id' => 'The Allocation must reference the target for this Ward and Intervention in the current effective approved Plan.',
            ]);
        }

        return $target;
    }

    private function remainingDispatchQuantityForAllocationSeries(
        CampaignResourceAllocation $allocation
    ): int {
        $campaignWardId = (int) $allocation->campaign_ward_id;
        $campaignInterventionId = (int) $allocation->campaign_intervention_id;
        $resourceId = (int) $allocation->campaign_resource_id;

        if ($this->campaignRepository->campaignResourceAllocationSeriesCancelled(
            $campaignWardId,
            $campaignInterventionId,
            $resourceId
        )) {
            return 0;
        }

        $effective = $this->campaignRepository->effectiveCampaignResourceAllocationForScope(
            $campaignWardId,
            $campaignInterventionId,
            $resourceId
        );

        if (
            $effective === null
            || $effective->approved_quantity === null
            || $effective->required_before_start_quantity > $effective->approved_quantity
        ) {
            return 0;
        }

        $target = $this->campaignRepository->effectiveCampaignTarget(
            $campaignWardId,
            $campaignInterventionId
        );

        if (
            $target === null
            || (int) $target->campaign_target_id !== (int) $effective->campaign_target_id
        ) {
            return 0;
        }

        $dispatched = $this->campaignRepository
            ->totalDispatchedQuantityForCampaignResourceAllocationSeries(
                $campaignWardId,
                $campaignInterventionId,
                $resourceId
            );

        return max(0, (int) $effective->approved_quantity - $dispatched);
    }

    private function assertCampaignAllocationWindow(Campaign $campaign): void
    {
        if (! in_array($this->campaignStatusKey($campaign), ['draft', 'planning', 'active'], true)) {
            throw ValidationException::withMessages([
                'campaign' => 'Resource Allocations are allowed only while a Campaign is Draft, Planning, or Active.',
            ]);
        }
    }

    private function validatedCampaignTargetData(int $campaignId, array $data): array
    {
        $scopeId = (int) $data['campaign_ward_id'];
        $configurationId = (int) $data['campaign_intervention_id'];
        $scope = $this->campaignRepository->findCampaignWard($scopeId);
        $configuration = $this->campaignRepository->findCampaignIntervention($configurationId);

        if ($scope === null) {
            throw ValidationException::withMessages([
                'campaign_ward_id' => 'Choose an existing Campaign Ward.',
            ]);
        }

        if ($configuration === null) {
            throw ValidationException::withMessages([
                'campaign_intervention_id' => 'Choose an existing Campaign Intervention.',
            ]);
        }

        $scope = $this->campaignRepository->lockCampaignWard($scopeId);
        $configuration = $this->campaignRepository->lockCampaignIntervention($configurationId);

        if (
            (int) $scope->campaign_id !== $campaignId
            || (int) $configuration->campaign_id !== $campaignId
            || ! $configuration->is_active
        ) {
            throw ValidationException::withMessages([
                'campaign_intervention_id' => 'The Ward and active Intervention must belong to this Campaign.',
            ]);
        }

        $assessmentSourceId = $data['source_assessment_intervention_id'] ?? null;
        $waiverSourceId = $data['source_waiver_id'] ?? null;
        $adjustmentReason = $data['adjustment_reason'] ?? null;

        if ($assessmentSourceId !== null) {
            $estimate = $this->campaignRepository->findCampaignAssessmentIntervention(
                (int) $assessmentSourceId
            );
            $assessment = $estimate?->campaignAssessment;
            $assignment = $assessment?->campaignAssignment;
            $sourceScope = $assignment?->campaignWard;
            $sourceConfiguration = $estimate?->campaignIntervention;

            if (
                $estimate === null
                || $assessment === null
                || $assignment === null
                || $sourceScope === null
                || $sourceConfiguration === null
                || (int) $sourceConfiguration->campaign_id !== $campaignId
                || (int) $sourceConfiguration->campaign_intervention_id !== $configurationId
                || (int) $sourceScope->campaign_ward_id !== $scopeId
                || (int) $assessment->status_value_id !== $this->requiredCampaignStatusId('approved')
                || ! $this->campaignRepository->isLatestAssessmentRevision($assessment)
            ) {
                throw ValidationException::withMessages([
                    'source_assessment_intervention_id' => 'The selected estimate must be from the latest Approved assessment for this exact Ward and Intervention.',
                ]);
            }

            if ((int) $data['target_count'] !== (int) $estimate->estimated_target_count
                && $adjustmentReason === null) {
                throw ValidationException::withMessages([
                    'adjustment_reason' => 'Document why the target differs from the approved assessment estimate.',
                ]);
            }
        } else {
            $waiver = $this->campaignRepository->findCampaignAssessmentWaiver(
                (int) $waiverSourceId
            );
            $latestWaiver = $this->campaignRepository->lockLatestAssessmentWaiver(
                $scopeId,
                $configurationId
            );

            if (
                $waiver === null
                || (int) $waiver->campaign_ward_id !== $scopeId
                || (int) $waiver->campaign_intervention_id !== $configurationId
                || ! $configuration->assessment_required
                || $latestWaiver === null
                || (int) $latestWaiver->campaign_assessment_waiver_id !== (int) $waiver->campaign_assessment_waiver_id
                || $latestWaiver->decision !== 'waive'
            ) {
                throw ValidationException::withMessages([
                    'source_waiver_id' => 'The selected waiver must be the current valid decision for this exact Ward and Intervention.',
                ]);
            }

            if ($adjustmentReason === null) {
                throw ValidationException::withMessages([
                    'adjustment_reason' => 'Document the basis for a target sourced from an assessment waiver.',
                ]);
            }
        }

        return [
            'campaign_ward_id' => $scopeId,
            'campaign_intervention_id' => $configurationId,
            'target_count' => (int) $data['target_count'],
            'source_assessment_intervention_id' => $assessmentSourceId,
            'source_waiver_id' => $waiverSourceId,
            'adjustment_reason' => $adjustmentReason,
        ];
    }

    private function assertCampaignTargetSourceIsValid(
        CampaignTarget $target,
        CampaignPlanApproval $plan
    ): void {
        if ((int) $target->campaign_plan_approval_id !== (int) $plan->campaign_plan_approval_id) {
            throw ValidationException::withMessages([
                'target' => 'The Campaign Target does not belong to this Plan version.',
            ]);
        }

        $this->validatedCampaignTargetData((int) $plan->campaign_id, [
            'campaign_ward_id' => $target->campaign_ward_id,
            'campaign_intervention_id' => $target->campaign_intervention_id,
            'target_count' => $target->target_count,
            'source_assessment_intervention_id' => $target->source_assessment_intervention_id,
            'source_waiver_id' => $target->source_waiver_id,
            'adjustment_reason' => $target->adjustment_reason,
        ]);
    }

    private function validatedRequiredReason(string $reason, string $field): string
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                $field => 'A documented reason is required.',
            ]);
        }

        return $reason;
    }

    private function assertAssessmentReader(
        CampaignAssessment $assessment,
        User $actor
    ): void {
        if (ParentPortalAccess::isParentGuardian($actor)) {
            throw new AuthorizationException('Parent accounts cannot access Campaign workflows.');
        }

        if ($actor->can('manage master data')) {
            return;
        }

        $this->authorizeCampaignHealthWorker($actor);
        $assignment = $this->campaignRepository->findCampaignAssignment(
            (int) $assessment->campaign_assignment_id
        );

        if ($assignment === null) {
            throw (new ModelNotFoundException)->setModel(
                CampaignAssignment::class,
                [$assessment->campaign_assignment_id]
            );
        }

        $this->assertWorkerOwnsActiveAssignment($assignment, $actor);
    }

    private function authorizeCampaignAdministration(User $actor): void
    {
        if (
            ParentPortalAccess::isParentGuardian($actor)
            || ! $actor->can('manage master data')
        ) {
            throw new AuthorizationException('The manage master data permission is required.');
        }
    }

    private function authorizeCampaignReviewer(User $actor): void
    {
        $this->authorizeCampaignAdministration($actor);

        if ($this->campaignRepository->isActiveHealthWorker((int) $actor->getKey())) {
            throw new AuthorizationException('Health Workers cannot review Campaign Assessments or Plans.');
        }
    }

    private function normalizeCampaignCode(mixed $campaignCode): string
    {
        if (! is_string($campaignCode) || trim($campaignCode) === '') {
            throw ValidationException::withMessages([
                'campaign_code' => 'A Campaign Code is required.',
            ]);
        }

        return Str::upper(trim($campaignCode));
    }

    private function normalizeCampaignDateFields(array $data): array
    {
        foreach (['start_date' => 'starts_on', 'end_date' => 'ends_on'] as $input => $column) {
            if (! array_key_exists($input, $data)) {
                continue;
            }

            if (array_key_exists($column, $data) && $data[$column] !== $data[$input]) {
                throw ValidationException::withMessages([
                    $input => 'Provide either the application date field or the database field, not conflicting values.',
                ]);
            }

            $data[$column] = $data[$input];
            unset($data[$input]);
        }

        return $data;
    }

    private function validateCampaignFields(array $data): array
    {
        return Validator::make($data, [
            'campaign_code' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:200'],
            'campaign_type' => ['required', Rule::in(['preventive', 'outbreak_response'])],
            'disease_id' => ['required', 'integer'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'description' => ['nullable', 'string'],
        ])->validate();
    }

    private function rejectUnexpectedFields(array $data, array $allowedFields): void
    {
        $unexpectedFields = array_diff(array_keys($data), $allowedFields);

        if ($unexpectedFields !== []) {
            $field = (string) reset($unexpectedFields);

            throw ValidationException::withMessages([
                $field => 'This field cannot be changed through this operation.',
            ]);
        }
    }

    private function validatedAssignmentTime(?string $value, string $field): CarbonImmutable
    {
        $validated = Validator::make(
            [$field => $value ?? now()->toDateTimeString()],
            [$field => ['required', 'date']]
        )->validate();

        return CarbonImmutable::parse($validated[$field]);
    }

    private function assertCampaignNotClosedOrCancelled(Campaign $campaign): void
    {
        if (! $this->canUpdateCampaign($campaign)) {
            throw ValidationException::withMessages([
                'campaign' => 'Closed or cancelled Campaigns cannot be edited.',
            ]);
        }
    }

    private function assertCampaignConfigurationWindow(Campaign $campaign): void
    {
        if (! $this->canConfigureCampaign($campaign)) {
            throw ValidationException::withMessages([
                'campaign' => 'Campaign configuration can only change while the Campaign is Draft or Planning.',
            ]);
        }
    }

    private function assertCampaignAssignmentWindow(Campaign $campaign): void
    {
        if (! $this->canAssignHealthWorkersToCampaign($campaign)) {
            throw ValidationException::withMessages([
                'campaign' => 'Assignments are not allowed in the Campaign current lifecycle state.',
            ]);
        }
    }

    private function campaignStatusKey(Campaign $campaign): string
    {
        return $this->statusKey($campaign->status);
    }

    private function statusKey(MasterDataItem $status): string
    {
        if (
            ! $status->relationLoaded('category')
            || $status->category?->key !== 'status'
        ) {
            throw ValidationException::withMessages([
                'status_value_id' => 'Campaign status must belong to the general status category.',
            ]);
        }

        return (string) $status->key;
    }

    private function isUniqueConstraintViolation(
        QueryException $exception,
        string $indexName
    ): bool {
        $errorInfo = $exception->errorInfo;

        return is_array($errorInfo)
            && (int) ($errorInfo[1] ?? 0) === 1062
            && str_contains($exception->getMessage(), $indexName);
    }
}
