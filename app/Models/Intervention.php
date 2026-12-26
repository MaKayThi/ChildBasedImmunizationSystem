<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Intervention extends BaseModel
{
    protected $primaryKey = 'intervention_id';

    protected $fillable = [
        'name',
        'slug',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function campaignInterventions(): HasMany
    {
        return $this->hasMany(
            CampaignIntervention::class,
            'intervention_id',
            'intervention_id'
        );
    }
}
