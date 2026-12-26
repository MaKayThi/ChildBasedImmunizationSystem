<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignAssessment extends BaseModel
{
    protected $primaryKey = 'campaign_assessment_id';

    protected $fillable = [
        'campaign_assignment_id',
        'revision',
        'status_value_id',
        'assessment_date',
        'assessment_method',
        'assessment_notes',
        'submitted_by_user_id',
        'reviewed_by_user_id',
        'submitted_at',
        'reviewed_at',
        'review_notes',
        'supersedes_assessment_id',
    ];

    protected $casts = [
        'revision' => 'integer',
        'assessment_date' => 'date',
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
            'supersedes_assessment_id',
            'campaign_assessment_id'
        );
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(
            self::class,
            'supersedes_assessment_id',
            'campaign_assessment_id'
        );
    }

    public function interventionEstimates(): HasMany
    {
        return $this->hasMany(
            CampaignAssessmentIntervention::class,
            'campaign_assessment_id',
            'campaign_assessment_id'
        );
    }
}
