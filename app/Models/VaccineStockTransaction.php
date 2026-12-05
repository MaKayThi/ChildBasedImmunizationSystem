<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VaccineStockTransaction extends BaseModel
{
    protected $primaryKey = 'transaction_id';
    public $timestamps = false;
    protected $fillable = ['batch_id', 'transaction_type_value_id', 'quantity_change', 'reference_type', 'reference_id', 'performed_by_user_id', 'transaction_date', 'notes'];
    protected $casts = ['transaction_date' => 'datetime'];
    public function batch(): BelongsTo { return $this->belongsTo(VaccineStockBatch::class, 'batch_id', 'batch_id'); }
    public function performer(): BelongsTo { return $this->belongsTo(User::class, 'performed_by_user_id'); }
}
