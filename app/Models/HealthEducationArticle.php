<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthEducationArticle extends BaseModel
{
    protected $primaryKey = 'article_id';
    protected $fillable = ['author_user_id', 'category_value_id', 'title', 'body', 'status_value_id', 'published_at'];
    protected $casts = ['published_at' => 'datetime'];
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_user_id'); }
}
