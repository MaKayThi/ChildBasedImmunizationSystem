<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImmunizationGuideline extends BaseModel
{
    protected $primaryKey = 'guideline_id';
    protected $fillable = ['vaccine_id', 'guideline_name', 'version', 'dose_number', 'recommended_age_days', 'minimum_age_days', 'minimum_interval_days', 'effective_from', 'effective_until', 'notes', 'is_active'];
    protected $casts = ['effective_from' => 'date', 'effective_until' => 'date', 'is_active' => 'boolean'];

    public function vaccine(): BelongsTo { return $this->belongsTo(Vaccine::class, 'vaccine_id', 'vaccine_id'); }
}
