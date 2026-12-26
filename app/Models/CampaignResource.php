<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignResource extends BaseModel
{
    protected $primaryKey = 'campaign_resource_id';

    protected $fillable = [
        'resource_kind',
        'name',
        'unit',
        'vaccine_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function vaccine(): BelongsTo
    {
        return $this->belongsTo(Vaccine::class, 'vaccine_id', 'vaccine_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(
            CampaignResourceAllocation::class,
            'campaign_resource_id',
            'campaign_resource_id'
        );
    }
}
