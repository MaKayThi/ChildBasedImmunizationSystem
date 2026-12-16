<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionChild extends BaseModel
{
    protected $primaryKey = 'session_child_id';
    public $timestamps = false;
    protected $fillable = ['session_id', 'child_id', 'attendance_status_value_id', 'notes', 'created_at'];
    public function session(): BelongsTo { return $this->belongsTo(VaccinationSession::class, 'session_id', 'session_id'); }
    public function child(): BelongsTo { return $this->belongsTo(Child::class, 'child_id', 'child_id'); }
    public function attendanceStatus(): BelongsTo { return $this->belongsTo(MasterDataItem::class, 'attendance_status_value_id'); }
}
