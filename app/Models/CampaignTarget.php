<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignTarget extends BaseModel
{
    protected $primaryKey = 'campaign_target_id';

    protected $fillable = [
        'campaign_plan_approval_id',
        'campaign_ward_id',
        'campaign_intervention_id',
        'target_count',
        'source_assessment_intervention_id',
        'source_waiver_id',
        'adjustment_reason',
        'created_by_user_id',
        'supersedes_target_id',
    ];

    protected $casts = [
        'target_count' => 'integer',
    ];

    public function planApproval(): BelongsTo
    {
        return $this->belongsTo(
            CampaignPlanApproval::class,
            'campaign_plan_approval_id',
            'campaign_plan_approval_id'
        );
    }

    public function campaignWard(): BelongsTo
    {
        return $this->belongsTo(
            CampaignWard::class,
            'campaign_ward_id',
            'campaign_ward_id'
        );
    }

    public function campaignIntervention(): BelongsTo
    {
        return $this->belongsTo(
            CampaignIntervention::class,
            'campaign_intervention_id',
            'campaign_intervention_id'
        );
    }

    public function sourceAssessmentIntervention(): BelongsTo
    {
        return $this->belongsTo(
            CampaignAssessmentIntervention::class,
            'source_assessment_intervention_id',
            'campaign_assessment_intervention_id'
        );
    }

    public function sourceWaiver(): BelongsTo
    {
        return $this->belongsTo(
            CampaignAssessmentWaiver::class,
            'source_waiver_id',
            'campaign_assessment_waiver_id'
        );
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'supersedes_target_id',
            'campaign_target_id'
        );
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(
            self::class,
            'supersedes_target_id',
            'campaign_target_id'
        );
    }

    public function activities(): HasMany
    {
        return $this->hasMany(
            CampaignActivity::class,
            'campaign_target_id',
            'campaign_target_id'
        );
    }

    public function resourceAllocations(): HasMany
    {
        return $this->hasMany(
            CampaignResourceAllocation::class,
            'campaign_target_id',
            'campaign_target_id'
        );
    }
}
