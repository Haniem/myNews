<?php

namespace App\Providers;

use App\Actions\Publications\PublishPublicationAction;
use App\Actions\Publications\CreatePublicationAction;
use App\Actions\Publications\UpdatePublicationAction;
use App\Actions\Publications\SchedulePublicationAction;
use App\Actions\Publications\ListUnpublishedPublicationsAction;
use App\Contracts\Actions\ListUnpublishedPublicationsActionContract;
use App\Actions\Comments\CreateCommentAction;
use App\Actions\Comments\UpdateCommentAction;
use App\Actions\Comments\ToggleCommentLikeAction;
use App\Contracts\Actions\CreatePublicationActionContract;
use App\Contracts\Actions\UpdatePublicationActionContract;
use App\Contracts\Actions\SchedulePublicationActionContract;
use App\Contracts\Actions\CreateCommentActionContract;
use App\Contracts\Actions\UpdateCommentActionContract;
use App\Contracts\Actions\ToggleCommentLikeActionContract;
use App\Adapters\Weather\OpenMeteoWeatherClient;
use App\Contracts\Actions\PublishPublicationActionContract;
use App\Contracts\External\WeatherClientContract;
use Illuminate\Support\ServiceProvider;

class BindingsServiceProvider extends ServiceProvider
{
    public array $bindings = [
        PublishPublicationActionContract::class => PublishPublicationAction::class,
        CreatePublicationActionContract::class => CreatePublicationAction::class,
        UpdatePublicationActionContract::class => UpdatePublicationAction::class,
        SchedulePublicationActionContract::class => SchedulePublicationAction::class,
        ListUnpublishedPublicationsActionContract::class => ListUnpublishedPublicationsAction::class,
        CreateCommentActionContract::class => CreateCommentAction::class,
        UpdateCommentActionContract::class => UpdateCommentAction::class,
        ToggleCommentLikeActionContract::class => ToggleCommentLikeAction::class,
        WeatherClientContract::class => OpenMeteoWeatherClient::class,
    ];
}
