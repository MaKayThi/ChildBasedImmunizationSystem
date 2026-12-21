<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Village extends BaseModel
{
    protected $table = 'wards';
    protected $fillable = ['township_id', 'parent_ward_id', 'source_id', 'name', 'name_local', 'slug', 'postal_code', 'latitude', 'longitude'];

    public function township(): BelongsTo
    {
        return $this->belongsTo(Township::class);
    }

    public function parentArea(): BelongsTo
    {
        return $this->belongsTo(Ward::class, 'parent_ward_id');
    }

    public function userAddresses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(UserAddress::class, 'ward_id');
    }
}
