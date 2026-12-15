<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildRegistrationVaccination extends BaseModel
{
    protected $primaryKey = 'registration_vaccination_id';

    protected $fillable = [
        'registration_id',
        'vaccine_id',
        'dose_number',
        'reported_administered_at',
        'verified_administered_at',
        'verified_by_user_id',
    ];

    protected $casts = [
        'dose_number' => 'integer',
        'reported_administered_at' => 'date',
        'verified_administered_at' => 'date',
    ];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(ChildRegistration::class, 'registration_id', 'registration_id');
    }

    public function vaccine(): BelongsTo
    {
        return $this->belongsTo(Vaccine::class, 'vaccine_id', 'vaccine_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }
}
