<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignWard extends BaseModel
{
    protected $primaryKey = 'campaign_ward_id';

    protected $fillable = [
        'campaign_id',
        'ward_id',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'campaign_id', 'campaign_id');
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class, 'ward_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(
            CampaignAssignment::class,
            'campaign_ward_id',
            'campaign_ward_id'
        );
    }

    public function waivers(): HasMany
    {
        return $this->hasMany(
            CampaignAssessmentWaiver::class,
            'campaign_ward_id',
            'campaign_ward_id'
        );
    }

    public function targets(): HasMany
    {
        return $this->hasMany(
            CampaignTarget::class,
            'campaign_ward_id',
            'campaign_ward_id'
        );
    }

    public function resourceAllocations(): HasMany
    {
        return $this->hasMany(
            CampaignResourceAllocation::class,
            'campaign_ward_id',
            'campaign_ward_id'
        );
    }
}
