<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExternalEvent;
use App\Models\Publication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AfishaController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = auth('sanctum')->user();
        $cityIds = collect($request->input('city_ids', []))->map(fn ($id) => (int) $id)->filter();
        $regionIds = collect();
        if ($user && $cityIds->isEmpty()) {
            $user->loadMissing(['cities:id', 'regions:id']);
            $cityIds = $user->cities->pluck('id');
            $regionIds = $user->regions->pluck('id');
        }

        $external = ExternalEvent::query()->with('city:id,region_id,name')->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()))->where('starts_at', '<=', now()->addMonths(4));
        $local = Publication::query()->published()->whereHas('event', fn ($query) => $query->where('starts_at', '>=', now()->startOfDay()))->with(['city:id,region_id,name', 'event']);
        if ($cityIds->isNotEmpty() || $regionIds->isNotEmpty()) {
            $scope = fn ($query) => $query->whereIn('city_id', $cityIds)->orWhereHas('city', fn ($city) => $city->whereIn('region_id', $regionIds));
            $external->where($scope); $local->where($scope);
        }

        $items = $external->orderBy('starts_at')->limit(300)->get()->map(fn ($event) => [
            'id' => 'external-'.$event->id, 'source' => $event->provider, 'city' => $event->city->only(['id', 'name']),
            'title' => $event->title, 'description' => $event->description, 'category' => $event->category,
            'venue' => $event->venue, 'price' => $event->price, 'age_restriction' => $event->age_restriction,
            'image_url' => $event->image_url, 'url' => $event->external_url, 'starts_at' => $event->starts_at, 'ends_at' => $event->ends_at,
        ])->concat($local->limit(100)->get()->map(fn ($publication) => [
            'id' => 'local-'.$publication->id, 'source' => 'community', 'city' => $publication->city->only(['id', 'name']),
            'title' => $publication->title, 'description' => $publication->body, 'category' => $publication->category,
            'venue' => $publication->event->venue, 'price' => null, 'age_restriction' => null, 'image_url' => null,
            'url' => '/publications/'.$publication->id, 'starts_at' => $publication->event->starts_at, 'ends_at' => $publication->event->ends_at,
        ]))->sortBy('starts_at')->values();

        $groups = $items->groupBy('city.id')->map(fn ($events) => ['city' => $events->first()['city'], 'events' => $events->values()])->sortBy('city.name')->values();
        return response()->json(['data' => $groups, 'meta' => ['events_count' => $items->count(), 'cities_count' => $groups->count(), 'personalized' => (bool) $user]]);
    }
}
