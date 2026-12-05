<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VaccineStock extends BaseModel
{
    protected $table = 'vaccine_stock';
    protected $primaryKey = 'stock_id';
    protected $fillable = ['batch_id', 'quantity_on_hand'];
    protected $casts = ['quantity_on_hand' => 'integer'];
    public $timestamps = false;

    public function batch(): BelongsTo { return $this->belongsTo(VaccineStockBatch::class, 'batch_id', 'batch_id'); }
}
