<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Vaccine extends BaseModel
{
    protected $primaryKey = 'vaccine_id';
    protected $fillable = ['vaccine_name', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public function guidelines(): HasMany { return $this->hasMany(ImmunizationGuideline::class, 'vaccine_id', 'vaccine_id'); }
    public function schedules(): HasMany { return $this->hasMany(VaccinationSchedule::class, 'vaccine_id', 'vaccine_id'); }
}
