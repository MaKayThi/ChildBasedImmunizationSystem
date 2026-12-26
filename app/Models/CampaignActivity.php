<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignActivity extends BaseModel
{
    protected $primaryKey = 'campaign_activity_id';

    protected $fillable = [
        'campaign_assignment_id',
        'campaign_intervention_id',
        'campaign_target_id',
        'status_value_id',
        'activity_at',
        'activity_notes',
        'recorded_by_user_id',
        'submitted_at',
        'supersedes_activity_id',
    ];

    protected $casts = [
        'activity_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function campaignAssignment(): BelongsTo
    {
        return $this->belongsTo(
            CampaignAssignment::class,
            'campaign_assignment_id',
            'campaign_assignment_id'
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

    public function campaignTarget(): BelongsTo
    {
        return $this->belongsTo(
            CampaignTarget::class,
            'campaign_target_id',
            'campaign_target_id'
        );
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_value_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'supersedes_activity_id',
            'campaign_activity_id'
        );
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(
            self::class,
            'supersedes_activity_id',
            'campaign_activity_id'
        );
    }

    public function individualRecords(): HasMany
    {
        return $this->hasMany(
            CampaignIndividualRecord::class,
            'campaign_activity_id',
            'campaign_activity_id'
        );
    }

    public function aggregateTallies(): HasMany
    {
        return $this->hasMany(
            CampaignAggregateTally::class,
            'campaign_activity_id',
            'campaign_activity_id'
        );
    }

    public function reportActivities(): HasMany
    {
        return $this->hasMany(
            CampaignReportActivity::class,
            'campaign_activity_id',
            'campaign_activity_id'
        );
    }
}
