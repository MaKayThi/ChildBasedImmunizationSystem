<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowUpLog extends BaseModel
{
    protected $primaryKey = 'follow_up_id';
    public $timestamps = false;
    protected $fillable = ['child_id', 'user_id', 'session_id', 'follow_up_date', 'follow_up_type_value_id', 'outcome_value_id', 'next_follow_up_date', 'notes'];
    protected $casts = ['follow_up_date' => 'date', 'next_follow_up_date' => 'date'];
    public function child(): BelongsTo { return $this->belongsTo(Child::class, 'child_id', 'child_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function session(): BelongsTo { return $this->belongsTo(VaccinationSession::class, 'session_id', 'session_id'); }
}
