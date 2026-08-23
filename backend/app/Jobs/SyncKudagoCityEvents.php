<?php

namespace App\Jobs;

use App\Models\City;
use App\Models\ExternalEvent;
use App\Services\Afisha\KudagoProvider;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SyncKudagoCityEvents implements ShouldQueue
{
    use Queueable;
    public int $tries = 3;
    public int $timeout = 90;
    public function __construct(public int $cityId, public string $locationSlug) {}

    public function handle(KudagoProvider $provider): void
    {
        $city = City::query()->findOrFail($this->cityId);
        foreach ($provider->events($this->locationSlug) as $raw) {
            try {
                $data = $provider->normalize($raw);
                ExternalEvent::query()->updateOrCreate(['provider' => 'kudago', 'external_id' => $data['external_id']], $data + ['city_id' => $city->id]);
            } catch (Throwable) { continue; }
        }
        ExternalEvent::query()->where('provider', 'kudago')->where('city_id', $city->id)->where('ends_at', '<', now()->subDay())->delete();
    }
}
