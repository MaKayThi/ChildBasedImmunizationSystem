<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionVaccine extends BaseModel
{
    protected $primaryKey = 'session_vaccine_id';
    public $timestamps = false;
    protected $fillable = ['session_id', 'vaccine_id', 'planned_quantity', 'created_at'];
    public function session(): BelongsTo { return $this->belongsTo(VaccinationSession::class, 'session_id', 'session_id'); }
    public function vaccine(): BelongsTo { return $this->belongsTo(Vaccine::class, 'vaccine_id', 'vaccine_id'); }
}
