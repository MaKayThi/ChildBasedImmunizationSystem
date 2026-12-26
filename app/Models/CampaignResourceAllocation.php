<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignResourceAllocation extends BaseModel
{
    protected $primaryKey = 'campaign_resource_allocation_id';

    protected $fillable = [
        'campaign_ward_id',
        'campaign_intervention_id',
        'campaign_resource_id',
        'campaign_target_id',
        'allocation_version',
        'status_value_id',
        'planned_quantity',
        'approved_quantity',
        'required_before_start_quantity',
        'submitted_by_user_id',
        'reviewed_by_user_id',
        'submitted_at',
        'reviewed_at',
        'review_notes',
        'revision_reason',
        'supersedes_allocation_id',
    ];

    protected $casts = [
        'allocation_version' => 'integer',
        'planned_quantity' => 'integer',
        'approved_quantity' => 'integer',
        'required_before_start_quantity' => 'integer',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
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

    public function campaignResource(): BelongsTo
    {
        return $this->belongsTo(
            CampaignResource::class,
            'campaign_resource_id',
            'campaign_resource_id'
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
            'supersedes_allocation_id',
            'campaign_resource_allocation_id'
        );
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(
            self::class,
            'supersedes_allocation_id',
            'campaign_resource_allocation_id'
        );
    }

    public function movements(): HasMany
    {
        return $this->hasMany(
            CampaignResourceMovement::class,
            'campaign_resource_allocation_id',
            'campaign_resource_allocation_id'
        );
    }
}
