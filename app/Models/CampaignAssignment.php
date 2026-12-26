<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignAssignment extends BaseModel
{
    protected $primaryKey = 'campaign_assignment_id';

    protected $fillable = [
        'campaign_ward_id',
        'health_worker_id',
        'assignment_version',
        'status_value_id',
        'assigned_by_user_id',
        'assigned_at',
        'ended_at',
        'ending_reason',
    ];

    protected $casts = [
        'assignment_version' => 'integer',
        'assigned_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function campaignWard(): BelongsTo
    {
        return $this->belongsTo(
            CampaignWard::class,
            'campaign_ward_id',
            'campaign_ward_id'
        );
    }

    public function healthWorker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'health_worker_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_user_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_value_id');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(
            CampaignAssessment::class,
            'campaign_assignment_id',
            'campaign_assignment_id'
        );
    }

    public function activities(): HasMany
    {
        return $this->hasMany(
            CampaignActivity::class,
            'campaign_assignment_id',
            'campaign_assignment_id'
        );
    }

    public function reports(): HasMany
    {
        return $this->hasMany(
            CampaignReport::class,
            'campaign_assignment_id',
            'campaign_assignment_id'
        );
    }

    public function resourceMovements(): HasMany
    {
        return $this->hasMany(
            CampaignResourceMovement::class,
            'campaign_assignment_id',
            'campaign_assignment_id'
        );
    }
}
