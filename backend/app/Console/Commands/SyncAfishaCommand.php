<?php

namespace App\Console\Commands;

use App\Jobs\SyncKudagoCityEvents;
use App\Models\City;
use App\Services\Afisha\KudagoProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SyncAfishaCommand extends Command
{
    protected $signature = 'afisha:sync {--now : Выполнить синхронизацию без очереди}';
    protected $description = 'Синхронизировать события открытых провайдеров афиши';

    public function handle(KudagoProvider $provider): int
    {
        $locations = collect($provider->locations());
        $cities = City::query()->whereIn('name', $locations->pluck('name'))->get();
        foreach ($cities as $city) {
            $location = $locations->first(fn ($item) => Str::lower($item['name']) === Str::lower($city->name));
            if (!$location) continue;
            $job = new SyncKudagoCityEvents($city->id, $location['slug']);
            $this->option('now') ? dispatch_sync($job) : dispatch($job);
            $this->line("{$city->name}: {$location['slug']}");
        }
        $this->info("Поставлено в очередь: {$cities->count()} городов.");
        return self::SUCCESS;
    }
}
