<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignReport extends BaseModel
{
    protected $primaryKey = 'campaign_report_id';

    protected $fillable = [
        'campaign_assignment_id',
        'period_start',
        'period_end',
        'revision',
        'status_value_id',
        'report_summary',
        'submitted_by_user_id',
        'reviewed_by_user_id',
        'submitted_at',
        'reviewed_at',
        'review_notes',
        'supersedes_report_id',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'revision' => 'integer',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function campaignAssignment(): BelongsTo
    {
        return $this->belongsTo(
            CampaignAssignment::class,
            'campaign_assignment_id',
            'campaign_assignment_id'
        );
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_value_id');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'supersedes_report_id',
            'campaign_report_id'
        );
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(
            self::class,
            'supersedes_report_id',
            'campaign_report_id'
        );
    }

    public function reportActivities(): HasMany
    {
        return $this->hasMany(
            CampaignReportActivity::class,
            'campaign_report_id',
            'campaign_report_id'
        );
    }
}
