<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Carbon\Carbon;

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
    public function status(): BelongsTo { return $this->belongsTo(MasterDataItem::class, 'status_value_id'); }
    public function latestRecord(): HasOne { return $this->hasOne(VaccinationRecord::class, 'schedule_id', 'schedule_id')->latestOfMany('administered_at'); }

    public function calculatedStatusKey(?Carbon $asOf = null): ?string
    {
        if ($this->completed_at) {
            return 'completed';
        }

        if ($this->requires_manual_review || ! $this->due_date) {
            return null;
        }

        return self::scheduledStatusKey($this->due_date, $asOf);
    }

    public function isSkippedAt(?Carbon $asOf = null): bool
    {
        return $this->calculatedStatusKey($asOf) === 'skipped';
    }

    public static function scheduledStatusKey(Carbon $dueDate, ?Carbon $asOf = null): string
    {
        $dueDate = $dueDate->copy()->startOfDay();
        $asOf = ($asOf ?? today())->copy()->startOfDay();

        if ($asOf->lt($dueDate)) {
            return 'upcoming';
        }

        return $asOf->lt($dueDate->copy()->addMonthsNoOverflow(6)->startOfDay())
            ? 'overdue'
            : 'skipped';
    }
}
