<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class VaccinationSession extends BaseModel
{
    protected $primaryKey = 'session_id';
    public $timestamps = false;
    protected $fillable = ['created_by_user_id', 'session_name', 'session_date', 'village_id', 'location', 'start_time', 'end_time', 'status_value_id', 'session_type', 'milestone_age_months', 'notes', 'created_at'];
    protected $casts = [
        'session_date' => 'date',
        'milestone_age_months' => 'integer',
        'created_at' => 'datetime',
    ];

    public function getSessionTypeAttribute(?string $value): string
    {
        return $value ?? 'catch_up';
    }

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by_user_id'); }
    public function village(): BelongsTo { return $this->belongsTo(Village::class, 'village_id', 'id'); }
    public function status(): BelongsTo { return $this->belongsTo(MasterDataItem::class, 'status_value_id'); }
    public function vaccines(): HasMany { return $this->hasMany(SessionVaccine::class, 'session_id', 'session_id'); }
    public function children(): HasMany { return $this->hasMany(SessionChild::class, 'session_id', 'session_id'); }
    public function vaccinationRecords(): HasMany { return $this->hasMany(VaccinationRecord::class, 'session_id', 'session_id'); }
    public function vaccineRequest(): HasOne { return $this->hasOne(VaccineRequest::class, 'session_id', 'session_id'); }
    public function notifications(): HasMany { return $this->hasMany(Notification::class, 'session_id', 'session_id'); }
}
