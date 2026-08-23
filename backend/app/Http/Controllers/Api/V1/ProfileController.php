<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->data($request->user()->load(['regions:id,name', 'cities:id,region_id,name']))]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        DB::transaction(function () use ($request, $user) {
            $data = $request->safe()->only(['name', 'bio', 'phone', 'telegram', 'website']);
            if ($request->hasFile('avatar')) {
                if ($user->avatar_path) Storage::disk('public')->delete($user->avatar_path);
                $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
            }
            $user->update($data);
            $user->regions()->sync($request->input('region_ids', []));
            $user->cities()->sync($request->input('city_ids', []));
        });

        return response()->json(['data' => $this->data($user->fresh()->load(['regions:id,name', 'cities:id,region_id,name']))]);
    }

    public function rankedCities(Request $request): JsonResponse
    {
        $user = $request->user();
        $cities = $user->cities()->with(['region:id,name', 'districts:id,city_id,name'])->get(['cities.id', 'cities.region_id', 'cities.name']);
        $publicationCounts = DB::table('publications')->selectRaw('city_id, COUNT(*) AS total')->where('author_id', $user->id)->whereIn('city_id', $cities->pluck('id'))->groupBy('city_id')->pluck('total', 'city_id');
        $commentCounts = DB::table('comments')->join('publications', 'publications.id', '=', 'comments.publication_id')->selectRaw('publications.city_id, COUNT(*) AS total')->where('comments.user_id', $user->id)->whereIn('publications.city_id', $cities->pluck('id'))->groupBy('publications.city_id')->pluck('total', 'publications.city_id');
        $data = $cities->map(function ($city) use ($publicationCounts, $commentCounts) {
            $publications = (int) ($publicationCounts[$city->id] ?? 0); $comments = (int) ($commentCounts[$city->id] ?? 0);
            return ['id' => $city->id, 'name' => $city->name, 'region' => $city->region->name, 'districts' => $city->districts, 'publications_count' => $publications, 'comments_count' => $comments, 'activity_count' => $publications + $comments];
        })->sortByDesc('activity_count')->values();
        return response()->json(['data' => $data]);
    }

    private function data($user): array
    {
        return [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role->value,
            'avatar_url' => $user->avatar_path ? url('/storage/'.$user->avatar_path) : null,
            'bio' => $user->bio, 'phone' => $user->phone, 'telegram' => $user->telegram, 'website' => $user->website,
            'regions' => $user->regions, 'cities' => $user->cities,
        ];
    }
}
