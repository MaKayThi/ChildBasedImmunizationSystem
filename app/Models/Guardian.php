<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guardian extends BaseModel
{
    protected $primaryKey = 'guardian_id';

    protected $fillable = [
        'user_id',
        'relationship_note',
        'full_name',
        'phone',
        'email',
        'ward_id',
        'address_detail',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function children(): HasMany
    {
        return $this->hasMany(Child::class, 'guardian_id', 'guardian_id');
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }
}
