<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Event extends Model
{
    use HasFactory;

    protected $fillable = ['publication_id', 'starts_at', 'ends_at', 'venue', 'latitude', 'longitude', 'capacity'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function publication(): BelongsTo { return $this->belongsTo(Publication::class); }
    public function weatherForecast(): HasOne { return $this->hasOne(WeatherForecast::class); }
}
