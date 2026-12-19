<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChildRegistration extends BaseModel
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CORRECTION_REQUESTED = 'correction_requested';

    public const STATUS_VERIFIED = 'verified';

    protected $primaryKey = 'registration_id';

    protected $fillable = [
        'parent_user_id',
        'ward_id',
        'child_name',
        'date_of_birth',
        'sex_value_id',
        'birth_weight',
        'place_of_birth',
        'birth_registration_number',
        'reported_vaccine_id',
        'reported_dose_number',
        'status',
        'correction_note',
        'child_id',
        'reviewed_by_user_id',
        'reviewed_at',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'birth_weight' => 'decimal:2',
        'reported_dose_number' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_user_id');
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id', 'child_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function sexValue(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'sex_value_id');
    }

    public function reportedVaccine(): BelongsTo
    {
        return $this->belongsTo(Vaccine::class, 'reported_vaccine_id', 'vaccine_id');
    }

    public function priorVaccinations(): HasMany
    {
        return $this->hasMany(ChildRegistrationVaccination::class, 'registration_id', 'registration_id');
    }
}
