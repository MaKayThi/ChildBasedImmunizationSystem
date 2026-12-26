<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignResourceMovement extends BaseModel
{
    protected $primaryKey = 'campaign_resource_movement_id';

    protected $fillable = [
        'campaign_resource_allocation_id',
        'campaign_assignment_id',
        'recorded_by_user_id',
        'vaccine_stock_transaction_id',
        'related_movement_id',
        'batch_id',
        'event_type',
        'stock_location',
        'quantity_change',
        'idempotency_key',
        'reason',
        'movement_at',
    ];

    protected $casts = [
        'quantity_change' => 'integer',
        'movement_at' => 'datetime',
    ];

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(
            CampaignResourceAllocation::class,
            'campaign_resource_allocation_id',
            'campaign_resource_allocation_id'
        );
    }

    public function campaignAssignment(): BelongsTo
    {
        return $this->belongsTo(
            CampaignAssignment::class,
            'campaign_assignment_id',
            'campaign_assignment_id'
        );
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function vaccineStockTransaction(): BelongsTo
    {
        return $this->belongsTo(
            VaccineStockTransaction::class,
            'vaccine_stock_transaction_id',
            'transaction_id'
        );
    }

    public function relatedMovement(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'related_movement_id',
            'campaign_resource_movement_id'
        );
    }

    public function relatedMovements(): HasMany
    {
        return $this->hasMany(
            self::class,
            'related_movement_id',
            'campaign_resource_movement_id'
        );
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(
            VaccineStockBatch::class,
            'batch_id',
            'batch_id'
        );
    }
}
