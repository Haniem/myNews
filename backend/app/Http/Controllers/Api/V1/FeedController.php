<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicationResource;
use App\Queries\PublicationFeedQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FeedController extends Controller
{
    public function __invoke(Request $request, PublicationFeedQuery $feed): AnonymousResourceCollection
    {
        return PublicationResource::collection($feed($request->only(['region_ids', 'city_ids', 'type', 'category', 'sort'])));
    }
}
