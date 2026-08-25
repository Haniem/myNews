<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('afisha:sync')->twiceDaily(5, 17)->withoutOverlapping();

Schedule::command('publications:publish-scheduled')->everyMinute()->withoutOverlapping();
