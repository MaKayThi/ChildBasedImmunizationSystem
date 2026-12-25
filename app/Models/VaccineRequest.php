<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VaccineRequest extends BaseModel
{
    protected $primaryKey = 'request_id';
    protected $fillable = [
        'village_id',
        'requested_by_user_id',
        'session_id',
        'target_children_count',
        'needed_by_date',
        'status_value_id',
        'notes',
    ];
    protected $casts = [
        'session_id' => 'integer',
        'target_children_count' => 'integer',
        'needed_by_date' => 'date',
    ];
    public function village(): BelongsTo { return $this->belongsTo(Village::class, 'village_id', 'id'); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by_user_id'); }
    public function status(): BelongsTo { return $this->belongsTo(MasterDataItem::class, 'status_value_id'); }
    public function session(): BelongsTo { return $this->belongsTo(VaccinationSession::class, 'session_id', 'session_id'); }
    public function items(): HasMany { return $this->hasMany(VaccineRequestItem::class, 'request_id', 'request_id'); }
}
