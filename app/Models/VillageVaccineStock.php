<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VillageVaccineStock extends BaseModel
{
    protected $table = 'village_vaccine_stock';
    protected $primaryKey = 'village_stock_id';
    protected $fillable = ['village_id', 'batch_id', 'quantity_on_hand'];
    protected $casts = ['quantity_on_hand' => 'integer'];
    public $timestamps = false;

    public function village(): BelongsTo
    {
        return $this->belongsTo(Ward::class, 'village_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(VaccineStockBatch::class, 'batch_id', 'batch_id');
    }
}
