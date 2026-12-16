<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VaccinationRecord extends BaseModel
{
    public const SOURCE_ADMINISTERED = 'administered';

    public const SOURCE_PARENT_REPORTED_VERIFIED = 'parent_reported_verified';

    public const SOURCE_HEALTH_WORKER_REPORTED = 'health_worker_reported';

    protected $primaryKey = 'record_id';

    public $timestamps = false;

    protected $fillable = [
        'child_id',
        'vaccine_id',
        'schedule_id',
        'session_id',
        'batch_id',
        'dose_number',
        'administered_at',
        'administered_by_user_id',
        'verified_by_user_id',
        'record_source',
        'notes',
        'created_at',
    ];

    protected $casts = [
        'administered_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id', 'child_id');
    }

    public function vaccine(): BelongsTo
    {
        return $this->belongsTo(Vaccine::class, 'vaccine_id', 'vaccine_id');
    }

    public function administeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'administered_by_user_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }
}
