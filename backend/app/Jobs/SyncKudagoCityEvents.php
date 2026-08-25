<?php

namespace App\Jobs;

use App\Models\City;
use App\Models\ExternalEvent;
use App\Services\Afisha\KudagoProvider;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncKudagoCityEvents implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 90;
    public function __construct(public readonly int $cityId, public readonly string $locationSlug) {}
    public function backoff(): array { return [60, 300, 900]; }

    public function handle(KudagoProvider $provider): void
    {
        $city = City::query()->findOrFail($this->cityId);
        foreach ($provider->events($this->locationSlug) as $raw) {
            try {
                $data = $provider->normalize($raw);
                ExternalEvent::query()->updateOrCreate(['provider' => 'kudago', 'external_id' => $data['external_id']], $data + ['city_id' => $city->id]);
            } catch (Throwable $exception) {
                Log::warning('KudaGo event skipped during sync.', ['city_id' => $city->id, 'exception' => $exception::class]);
            }
        }
        ExternalEvent::query()->where('provider', 'kudago')->where('city_id', $city->id)->where('ends_at', '<', now()->subDay())->delete();
    }

    public function failed(Throwable $exception): void
    {
        Log::error('KudaGo city events sync failed.', ['city_id' => $this->cityId, 'location_slug' => $this->locationSlug, 'exception' => $exception::class]);
    }
}
