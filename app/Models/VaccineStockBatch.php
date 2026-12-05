<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VaccineStockBatch extends BaseModel
{
    protected $primaryKey = 'batch_id';
    protected $fillable = ['vaccine_id', 'batch_number', 'manufacture_date', 'expiry_date', 'received_date', 'stock_status_value_id', 'minimum_stock_level'];
    protected $casts = ['manufacture_date' => 'date', 'expiry_date' => 'date', 'received_date' => 'date', 'minimum_stock_level' => 'integer'];
    public function vaccine(): BelongsTo { return $this->belongsTo(Vaccine::class, 'vaccine_id', 'vaccine_id'); }
}
