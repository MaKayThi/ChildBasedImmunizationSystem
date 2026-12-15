<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VaccinationSchedule extends BaseModel
{
    protected $primaryKey = 'schedule_id';
    protected $fillable = [
        'child_id',
        'vaccine_id',
        'guideline_id',
        'dose_number',
        'due_date',
        'requires_manual_review',
        'review_reason',
        'manual_reviewed_by_user_id',
        'manual_reviewed_at',
        'status_value_id',
        'reminder_date',
        'completed_at',
    ];
    protected $casts = [
        'due_date' => 'date',
        'requires_manual_review' => 'boolean',
        'manual_reviewed_at' => 'datetime',
        'reminder_date' => 'date',
        'completed_at' => 'datetime',
    ];
    public function child(): BelongsTo { return $this->belongsTo(Child::class, 'child_id', 'child_id'); }
    public function vaccine(): BelongsTo { return $this->belongsTo(Vaccine::class, 'vaccine_id', 'vaccine_id'); }
    public function guideline(): BelongsTo { return $this->belongsTo(ImmunizationGuideline::class, 'guideline_id', 'guideline_id'); }
    public function latestRecord(): HasOne { return $this->hasOne(VaccinationRecord::class, 'schedule_id', 'schedule_id')->latestOfMany('administered_at'); }
}
