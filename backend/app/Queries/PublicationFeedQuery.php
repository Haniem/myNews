<?php

namespace App\Queries;

use App\Models\Publication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class PublicationFeedQuery
{
    public function __invoke(array $filters): LengthAwarePaginator
    {
        return Publication::query()
            ->published()
            ->with(['author', 'city.region', 'organization', 'event.weatherForecast'])
            ->withCount(['comments', 'likes', 'views as unique_views_count'])
            ->withExists(['likes as liked_by_me' => fn ($query) => $query->where('user_id', request()->user()?->id)])
            ->when(
                ! empty($filters['region_ids']) || ! empty($filters['city_ids']),
                fn ($query) => $query->where(function ($location) use ($filters) {
                    $location->when(! empty($filters['region_ids']), fn ($q) => $q->whereHas('city', fn ($city) => $city->whereIn('region_id', $filters['region_ids'])));
                    if (! empty($filters['city_ids'])) {
                        empty($filters['region_ids'])
                            ? $location->whereIn('city_id', $filters['city_ids'])
                            : $location->orWhereIn('city_id', $filters['city_ids']);
                    }
                }),
            )
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->orderByDesc('is_pinned')
            ->when(
                ($filters['sort'] ?? 'newest') === 'popular',
                fn ($query) => $query->orderByDesc('unique_views_count')->orderByDesc('published_at'),
                fn ($query) => $query->orderByDesc('published_at'),
            )
            ->paginate(20)
            ->withQueryString();
    }
}
