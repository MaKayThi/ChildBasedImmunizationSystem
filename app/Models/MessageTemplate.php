<?php

namespace App\Models;

class MessageTemplate extends BaseModel
{
    protected $primaryKey = 'template_id';
    protected $fillable = ['template_code', 'template_name', 'channel', 'subject_template', 'body_template', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
}
