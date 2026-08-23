<?php

namespace App\DTO;

use Carbon\CarbonImmutable;

final readonly class WeatherForecastDTO
{
    public function __construct(
        public CarbonImmutable $date,
        public ?float $temperatureMax,
        public ?float $temperatureMin,
        public ?int $precipitationProbability,
        public ?float $windSpeedMax,
        public ?int $weatherCode,
    ) {}
}
