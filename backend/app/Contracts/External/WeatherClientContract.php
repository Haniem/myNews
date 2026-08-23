<?php

namespace App\Contracts\External;

use App\DTO\WeatherForecastDTO;
use DateTimeInterface;

interface WeatherClientContract
{
    public function forecast(float $latitude, float $longitude, DateTimeInterface $date): WeatherForecastDTO;
}
