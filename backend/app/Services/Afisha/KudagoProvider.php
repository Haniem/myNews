<?php

namespace App\Services\Afisha;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class KudagoProvider
{
    private function client(): PendingRequest
    {
        return Http::baseUrl(config('services.kudago.base_url'))->acceptJson()
            ->connectTimeout((int) config('services.kudago.connect_timeout'))->timeout((int) config('services.kudago.timeout'))
            ->retry(3, 500, fn (\Throwable $e) => $e instanceof ConnectionException || ($e instanceof RequestException && in_array($e->response->status(), [429, 500, 502, 503, 504], true)), throw: false);
    }
    public function locations(): array { return $this->client()->get('locations/', ['lang' => 'ru', 'fields' => 'slug,name'])->throw()->json(); }
    public function events(string $location): array
    {
        $response = $this->client()->get('events/', ['lang' => 'ru', 'location' => $location, 'actual_since' => now()->timestamp, 'actual_until' => now()->addMonths(4)->timestamp, 'page_size' => 100, 'order_by' => 'dates', 'text_format' => 'plain', 'fields' => 'id,title,description,categories,dates,place,price,age_restriction,images,site_url', 'expand' => 'place'])->throw()->json();
        return $response['results'] ?? [];
    }
    public function normalize(array $event): array
    {
        $dates = collect($event['dates'] ?? [])->filter(fn ($date) => ($date['end'] ?? $date['start'] ?? 0) >= now()->timestamp)->values(); $first = $dates->sortBy('start')->first();
        if (! $first) throw new RuntimeException('У события отсутствуют актуальные даты.');
        return ['external_id' => (string) $event['id'], 'title' => $event['title'], 'description' => Str::limit(strip_tags($event['description'] ?? ''), 3000), 'category' => $event['categories'][0] ?? null, 'venue' => data_get($event, 'place.title'), 'price' => $event['price'] ?: null, 'age_restriction' => $event['age_restriction'] ?: null, 'image_url' => data_get($event, 'images.0.image'), 'external_url' => $event['site_url'], 'starts_at' => now()->setTimestamp($first['start']), 'ends_at' => isset($first['end']) ? now()->setTimestamp($first['end']) : null, 'dates' => $dates->take(20)->all(), 'synced_at' => now()];
    }
}
