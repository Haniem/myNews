<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeatherForecast extends Model
{
    protected $fillable = ['event_id', 'forecast_date', 'temperature_max', 'temperature_min', 'precipitation_probability', 'wind_speed_max', 'weather_code', 'fetched_at'];
    protected function casts(): array { return ['forecast_date' => 'date', 'fetched_at' => 'datetime']; }
    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
}
