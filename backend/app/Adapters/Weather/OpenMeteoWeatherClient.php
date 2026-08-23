<?php

namespace App\Adapters\Weather;

use App\Contracts\External\WeatherClientContract;
use App\DTO\WeatherForecastDTO;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class OpenMeteoWeatherClient implements WeatherClientContract
{
    public function forecast(float $latitude, float $longitude, DateTimeInterface $date): WeatherForecastDTO
    {
        $day = CarbonImmutable::instance($date)->toDateString();

        $response = $this->client()->get('/forecast', [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'start_date' => $day,
            'end_date' => $day,
            'timezone' => 'auto',
            'daily' => 'temperature_2m_max,temperature_2m_min,precipitation_probability_max,wind_speed_10m_max,weather_code',
        ]);

        if ($response->failed()) {
            throw new RuntimeException("Weather API failed with status {$response->status()}.");
        }

        $daily = $response->json('daily');
        if (! is_array($daily) || empty($daily['time'][0])) {
            throw new RuntimeException('Weather API returned an invalid response.');
        }

        return new WeatherForecastDTO(
            date: CarbonImmutable::parse($daily['time'][0]),
            temperatureMax: isset($daily['temperature_2m_max'][0]) ? (float) $daily['temperature_2m_max'][0] : null,
            temperatureMin: isset($daily['temperature_2m_min'][0]) ? (float) $daily['temperature_2m_min'][0] : null,
            precipitationProbability: isset($daily['precipitation_probability_max'][0]) ? (int) $daily['precipitation_probability_max'][0] : null,
            windSpeedMax: isset($daily['wind_speed_10m_max'][0]) ? (float) $daily['wind_speed_10m_max'][0] : null,
            weatherCode: isset($daily['weather_code'][0]) ? (int) $daily['weather_code'][0] : null,
        );
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(config('services.weather.base_url'))
            ->acceptJson()
            ->connectTimeout((int) config('services.weather.connect_timeout'))
            ->timeout((int) config('services.weather.timeout'))
            ->retry(3, 300, fn (\Throwable $e) => $e instanceof ConnectionException || (method_exists($e, 'response') && in_array($e->response?->status(), [429, 500, 502, 503, 504], true)), throw: false);
    }
}
