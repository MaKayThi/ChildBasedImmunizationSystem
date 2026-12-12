<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImmunizationGuideline extends BaseModel
{
    protected $primaryKey = 'guideline_id';

    protected $fillable = [
        'vaccine_id',
        'guideline_name',
        'version',
        'dose_number',
        'recommended_age_days',
        'recommended_age_months',
        'minimum_age_days',
        'minimum_age_months',
        'maximum_age_days',
        'maximum_age_months',
        'minimum_interval_days',
        'minimum_interval_months',
        'effective_from',
        'effective_until',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'dose_number' => 'integer',
        'recommended_age_days' => 'integer',
        'recommended_age_months' => 'integer',
        'minimum_age_days' => 'integer',
        'minimum_age_months' => 'integer',
        'maximum_age_days' => 'integer',
        'maximum_age_months' => 'integer',
        'minimum_interval_days' => 'integer',
        'minimum_interval_months' => 'integer',
        'effective_from' => 'date',
        'effective_until' => 'date',
        'is_active' => 'boolean',
    ];

    public function vaccine(): BelongsTo
    {
        return $this->belongsTo(
            Vaccine::class,
            'vaccine_id',
            'vaccine_id'
        );
    }
}
