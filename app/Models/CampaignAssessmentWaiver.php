<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignAssessmentWaiver extends BaseModel
{
    protected $primaryKey = 'campaign_assessment_waiver_id';

    protected $fillable = [
        'campaign_ward_id',
        'campaign_intervention_id',
        'decision',
        'reason',
        'recorded_by_user_id',
        'recorded_at',
        'supersedes_waiver_id',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
    ];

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

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'supersedes_waiver_id',
            'campaign_assessment_waiver_id'
        );
    }

    public function subsequentDecisions(): HasMany
    {
        return $this->hasMany(
            self::class,
            'supersedes_waiver_id',
            'campaign_assessment_waiver_id'
        );
    }

    public function targets(): HasMany
    {
        return $this->hasMany(
            CampaignTarget::class,
            'source_waiver_id',
            'campaign_assessment_waiver_id'
        );
    }
}
