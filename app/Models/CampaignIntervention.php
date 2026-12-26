<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignIntervention extends BaseModel
{
    protected $primaryKey = 'campaign_intervention_id';

    protected $fillable = [
        'campaign_id',
        'intervention_id',
        'assessment_required',
        'resource_required',
        'recording_mode',
        'protocol_reference',
        'protocol_version',
        'is_active',
    ];

    protected $casts = [
        'assessment_required' => 'boolean',
        'resource_required' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'campaign_id', 'campaign_id');
    }

    public function intervention(): BelongsTo
    {
        return $this->belongsTo(
            Intervention::class,
            'intervention_id',
            'intervention_id'
        );
    }

    public function assessmentInterventions(): HasMany
    {
        return $this->hasMany(
            CampaignAssessmentIntervention::class,
            'campaign_intervention_id',
            'campaign_intervention_id'
        );
    }

    public function waivers(): HasMany
    {
        return $this->hasMany(
            CampaignAssessmentWaiver::class,
            'campaign_intervention_id',
            'campaign_intervention_id'
        );
    }

    public function targets(): HasMany
    {
        return $this->hasMany(
            CampaignTarget::class,
            'campaign_intervention_id',
            'campaign_intervention_id'
        );
    }

    public function activities(): HasMany
    {
        return $this->hasMany(
            CampaignActivity::class,
            'campaign_intervention_id',
            'campaign_intervention_id'
        );
    }

    public function resourceAllocations(): HasMany
    {
        return $this->hasMany(
            CampaignResourceAllocation::class,
            'campaign_intervention_id',
            'campaign_intervention_id'
        );
    }
}
