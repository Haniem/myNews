<?php

namespace App\Jobs;

use App\Contracts\External\WeatherClientContract;
use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class FetchEventWeatherJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 30;

    public function __construct(public readonly int $eventId) {}

    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(WeatherClientContract $weather): void
    {
        $event = Event::query()->findOrFail($this->eventId);
        $forecast = $weather->forecast((float) $event->latitude, (float) $event->longitude, $event->starts_at);

        $event->weatherForecast()->updateOrCreate(
            ['forecast_date' => $forecast->date->toDateString()],
            [
                'temperature_max' => $forecast->temperatureMax,
                'temperature_min' => $forecast->temperatureMin,
                'precipitation_probability' => $forecast->precipitationProbability,
                'wind_speed_max' => $forecast->windSpeedMax,
                'weather_code' => $forecast->weatherCode,
                'fetched_at' => now(),
            ],
        );
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Event weather refresh failed.', [
            'event_id' => $this->eventId,
            'exception' => $exception::class,
        ]);
    }
}
