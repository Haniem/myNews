<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalEvent extends Model
{
    protected $fillable = ['city_id', 'provider', 'external_id', 'title', 'description', 'category', 'venue', 'price', 'age_restriction', 'image_url', 'external_url', 'starts_at', 'ends_at', 'dates', 'synced_at'];
    protected function casts(): array { return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'synced_at' => 'datetime', 'dates' => 'array']; }
    public function city(): BelongsTo { return $this->belongsTo(City::class); }
}
