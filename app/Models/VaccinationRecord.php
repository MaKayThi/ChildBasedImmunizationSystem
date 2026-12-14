<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VaccinationRecord extends BaseModel
{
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
}
