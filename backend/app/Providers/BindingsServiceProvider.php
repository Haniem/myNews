<?php

namespace App\Providers;

use App\Actions\Publications\PublishPublicationAction;
use App\Adapters\Weather\OpenMeteoWeatherClient;
use App\Contracts\Actions\PublishPublicationActionContract;
use App\Contracts\External\WeatherClientContract;
use Illuminate\Support\ServiceProvider;

class BindingsServiceProvider extends ServiceProvider
{
    public array $bindings = [
        PublishPublicationActionContract::class => PublishPublicationAction::class,
        WeatherClientContract::class => OpenMeteoWeatherClient::class,
    ];
}
