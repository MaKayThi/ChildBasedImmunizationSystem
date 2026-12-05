<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserOtpVerification extends BaseModel
{
    protected $primaryKey = 'otp_id';
    public $timestamps = false;
    protected $fillable = ['user_id', 'otp_code_hash', 'verification_type', 'destination', 'expires_at', 'verified_at', 'attempts', 'is_used'];
    protected $casts = ['expires_at' => 'datetime', 'verified_at' => 'datetime', 'is_used' => 'boolean'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
