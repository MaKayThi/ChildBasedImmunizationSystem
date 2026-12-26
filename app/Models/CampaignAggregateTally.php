<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignAggregateTally extends BaseModel
{
    protected $primaryKey = 'campaign_aggregate_tally_id';

    protected $fillable = [
        'campaign_activity_id',
        'metric_key',
        'category',
        'unit',
        'quantity',
        'tallied_at',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'tallied_at' => 'datetime',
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
