<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommentImage extends Model
{
    protected $fillable = ['comment_id', 'path', 'original_name', 'size'];
    public function comment(): BelongsTo { return $this->belongsTo(Comment::class); }
}
