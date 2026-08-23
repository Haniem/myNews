<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = ['publication_id', 'user_id', 'body', 'is_hidden'];
    protected function casts(): array { return ['is_hidden' => 'boolean']; }
    public function publication(): BelongsTo { return $this->belongsTo(Publication::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function images(): HasMany { return $this->hasMany(CommentImage::class); }
}
