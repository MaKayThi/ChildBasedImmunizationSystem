<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ward extends BaseModel
{
    protected $fillable = ['township_id', 'parent_ward_id', 'source_id', 'name', 'name_local', 'slug', 'postal_code', 'latitude', 'longitude'];

    public function township(): BelongsTo { return $this->belongsTo(Township::class); }
    public function parentArea(): BelongsTo { return $this->belongsTo(self::class, 'parent_ward_id'); }
    public function childVillages(): HasMany { return $this->hasMany(self::class, 'parent_ward_id'); }
    public function streets(): HasMany { return $this->hasMany(Street::class); }
    public function userAddresses(): HasMany{ return $this->hasMany(UserAddress::class, 'ward_id');}
    public function healthWorkerAssignments(): HasMany { return $this->hasMany(HealthWorkerAssignment::class); }
}
