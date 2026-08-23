<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index(): JsonResponse
    {
        $regions = Region::query()->select(['id', 'name'])->withCount('cities')->orderBy('name')->get();
        return response()->json(['data' => $regions]);
    }

    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q'));
        if (mb_strlen($query) < 2) return response()->json(['data' => []]);

        $regions = Region::query()->where('name', 'ilike', "%{$query}%")->orderByRaw('CASE WHEN lower(name) = lower(?) THEN 0 ELSE 1 END', [$query])->orderBy('name')->limit(8)->get(['id', 'name'])
            ->map(fn ($region) => ['type' => 'region', 'id' => $region->id, 'name' => $region->name, 'parent' => 'Весь регион']);
        $cities = \App\Models\City::query()->with(['region:id,name', 'districts:id,city_id,name'])
            ->where('name', 'ilike', "%{$query}%")->orderByRaw('CASE WHEN lower(name) = lower(?) THEN 0 ELSE 1 END', [$query])->orderBy('name')->limit(20 - $regions->count())->get(['id', 'region_id', 'name'])
            ->map(fn ($city) => ['type' => 'city', 'id' => $city->id, 'name' => $city->name, 'parent' => $city->region->name, 'region_id' => $city->region_id, 'districts' => $city->districts]);

        return response()->json(['data' => $regions->concat($cities)->values()]);
    }
}
