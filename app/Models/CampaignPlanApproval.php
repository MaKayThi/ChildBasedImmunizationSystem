<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignPlanApproval extends BaseModel
{
    protected $primaryKey = 'campaign_plan_approval_id';

    protected $fillable = [
        'campaign_id',
        'plan_version',
        'status_value_id',
        'plan_notes',
        'submitted_by_user_id',
        'reviewed_by_user_id',
        'submitted_at',
        'reviewed_at',
        'review_notes',
        'supersedes_plan_approval_id',
    ];

    protected $casts = [
        'plan_version' => 'integer',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class, 'campaign_id', 'campaign_id');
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
            'supersedes_plan_approval_id',
            'campaign_plan_approval_id'
        );
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(
            self::class,
            'supersedes_plan_approval_id',
            'campaign_plan_approval_id'
        );
    }

    public function targets(): HasMany
    {
        return $this->hasMany(
            CampaignTarget::class,
            'campaign_plan_approval_id',
            'campaign_plan_approval_id'
        );
    }
}
