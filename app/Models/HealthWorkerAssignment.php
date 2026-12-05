<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthWorkerAssignment extends BaseModel
{
    protected $fillable = [
        'health_worker_id',
        'ward_id',
        'assigned_by_user_id',
        'assigned_at',
        'ended_at',
        'is_active',
    ];

    protected $casts = [
        'assigned_at' => 'date',
        'ended_at' => 'date',
        'is_active' => 'boolean',
    ];

    public function healthWorker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'health_worker_id');
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_user_id');
    }
}
