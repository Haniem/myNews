<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicationView extends Model
{
    protected $fillable = ['publication_id', 'user_id', 'viewer_key', 'last_viewed_at'];
    protected function casts(): array { return ['last_viewed_at' => 'datetime']; }
    public function publication(): BelongsTo { return $this->belongsTo(Publication::class); }
}
