<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignReportActivity extends BaseModel
{
    protected $primaryKey = 'campaign_report_activity_id';

    protected $fillable = [
        'campaign_report_id',
        'campaign_activity_id',
    ];

    public function campaignReport(): BelongsTo
    {
        return $this->belongsTo(
            CampaignReport::class,
            'campaign_report_id',
            'campaign_report_id'
        );
    }

    public function campaignActivity(): BelongsTo
    {
        return $this->belongsTo(
            CampaignActivity::class,
            'campaign_activity_id',
            'campaign_activity_id'
        );
    }
}
