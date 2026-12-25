<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VaccineRequestItem extends BaseModel
{
    protected $primaryKey = 'request_item_id';
    protected $fillable = [
        'request_id',
        'vaccine_id',
        'children_requiring_count',
        'required_doses',
        'available_stock',
        'requested_quantity',
        'approved_quantity',
        'received_quantity',
        'notes',
    ];
    protected $casts = [
        'children_requiring_count' => 'integer',
        'required_doses' => 'integer',
        'available_stock' => 'integer',
        'requested_quantity' => 'integer',
        'approved_quantity' => 'integer',
        'received_quantity' => 'integer',
    ];
    public $timestamps = false;

    public function request(): BelongsTo { return $this->belongsTo(VaccineRequest::class, 'request_id', 'request_id'); }
    public function vaccine(): BelongsTo { return $this->belongsTo(Vaccine::class, 'vaccine_id', 'vaccine_id'); }
}
