<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignAssessmentIntervention extends BaseModel
{
    protected $primaryKey = 'campaign_assessment_intervention_id';

    protected $fillable = [
        'campaign_assessment_id',
        'campaign_intervention_id',
        'estimated_target_count',
        'findings',
        'risk_details',
    ];

    protected $casts = [
        'estimated_target_count' => 'integer',
    ];

    public function campaignAssessment(): BelongsTo
    {
        return $this->belongsTo(
            CampaignAssessment::class,
            'campaign_assessment_id',
            'campaign_assessment_id'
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

    public function targets(): HasMany
    {
        return $this->hasMany(
            CampaignTarget::class,
            'source_assessment_intervention_id',
            'campaign_assessment_intervention_id'
        );
    }
}
