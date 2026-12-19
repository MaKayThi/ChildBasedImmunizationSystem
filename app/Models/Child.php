<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Child extends BaseModel
{
    protected $primaryKey = 'child_id';

    protected $fillable = [
        'guardian_id',
        'full_name',
        'date_of_birth',
        'sex_value_id',
        'birth_weight',
        'place_of_birth',
        'birth_registration_number',
        'household_id',
        'village_name',
        'registered_by_user_id',
    ];

    protected $casts = ['date_of_birth' => 'date', 'birth_weight' => 'decimal:2'];

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'guardian_id', 'guardian_id');
    }

    public function sexValue(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'sex_value_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(VaccinationSchedule::class, 'child_id', 'child_id');
    }

    public function vaccinationRecords(): HasMany
    {
        return $this->hasMany(VaccinationRecord::class, 'child_id', 'child_id');
    }

    public function registration(): HasOne
    {
        return $this->hasOne(ChildRegistration::class, 'child_id', 'child_id');
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_user_id');
    }

    public function getAgeLabelAttribute(): ?string
    {
        if (!$this->date_of_birth) {
        return null;
    }

        $today = today();
        $birthDate = $this->date_of_birth;

        if ($birthDate->greaterThan($today)) {
        return null;
    }

        $days = (int) $birthDate->diffInDays($today);

        if ($birthDate->copy()->addMonth()->greaterThan($today)) {
        return $days . ' days';
    }

        $months = (int) $birthDate->diffInMonths($today);

        if ($months < 24) {
        return $months . ' months';
    }

        $years = intdiv($months, 12);
    $remainingMonths = $months % 12;

        return $remainingMonths > 0
        ? "{$years} years {$remainingMonths} months"
        : "{$years} years";
        }
}
