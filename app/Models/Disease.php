<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Disease extends BaseModel
{
    protected $primaryKey = 'disease_id';

    protected $fillable = [
        'name',
        'slug',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class, 'disease_id', 'disease_id');
    }
}
