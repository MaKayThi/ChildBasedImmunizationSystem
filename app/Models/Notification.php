<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends BaseModel
{
    protected $primaryKey = 'notification_id';
    public $timestamps = false;
    protected $fillable = ['user_id', 'guardian_id', 'template_id', 'session_id', 'type_value_id', 'channel_value_id', 'status_value_id', 'title_snapshot', 'message_snapshot', 'sent_at', 'read_at', 'created_at'];
    protected $casts = ['sent_at' => 'datetime', 'read_at' => 'datetime', 'created_at' => 'datetime'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function guardian(): BelongsTo { return $this->belongsTo(Guardian::class, 'guardian_id', 'guardian_id'); }
    public function template(): BelongsTo { return $this->belongsTo(MessageTemplate::class, 'template_id', 'template_id'); }
}
