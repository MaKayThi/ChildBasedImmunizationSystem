<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignIndividualRecord extends BaseModel
{
    protected $primaryKey = 'campaign_individual_record_id';

    protected $fillable = [
        'campaign_activity_id',
        'recorded_at',
        'outcome_key',
        'participant_ref',
        'notes',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
    ];

    public function campaignActivity(): BelongsTo
    {
        return $this->belongsTo(
            CampaignActivity::class,
            'campaign_activity_id',
            'campaign_activity_id'
        );
    }
}
