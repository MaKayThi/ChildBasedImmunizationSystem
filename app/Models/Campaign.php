<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Campaign extends BaseModel
{
    protected $primaryKey = 'campaign_id';

    protected $fillable = [
        'campaign_code',
        'name',
        'campaign_type',
        'disease_id',
        'starts_on',
        'ends_on',
        'status_value_id',
        'created_by_user_id',
        'description',
        'on_hold_reason',
        'cancellation_reason',
        'activated_at',
        'completed_at',
        'closed_at',
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'activated_at' => 'datetime',
        'completed_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function setCampaignCodeAttribute(mixed $value): void
    {
        if (! is_string($value) || trim($value) === '') {
            throw ValidationException::withMessages([
                'campaign_code' => 'A Campaign Code is required.',
            ]);
        }

        $this->attributes['campaign_code'] = Str::upper(trim($value));
    }

    public function disease(): BelongsTo
    {
        return $this->belongsTo(Disease::class, 'disease_id', 'disease_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(MasterDataItem::class, 'status_value_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function campaignInterventions(): HasMany
    {
        return $this->hasMany(
            CampaignIntervention::class,
            'campaign_id',
            'campaign_id'
        );
    }

    public function campaignWards(): HasMany
    {
        return $this->hasMany(CampaignWard::class, 'campaign_id', 'campaign_id');
    }

    public function planApprovals(): HasMany
    {
        return $this->hasMany(
            CampaignPlanApproval::class,
            'campaign_id',
            'campaign_id'
        );
    }

    public function assignments(): HasManyThrough
    {
        return $this->hasManyThrough(
            CampaignAssignment::class,
            CampaignWard::class,
            'campaign_id',
            'campaign_ward_id',
            'campaign_id',
            'campaign_ward_id'
        );
    }

    public function resourceAllocations(): HasManyThrough
    {
        return $this->hasManyThrough(
            CampaignResourceAllocation::class,
            CampaignWard::class,
            'campaign_id',
            'campaign_ward_id',
            'campaign_id',
            'campaign_ward_id'
        );
    }
}
