<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Publications\RecordPublicationViewAction;
use App\Contracts\Actions\CreatePublicationActionContract;
use App\Contracts\Actions\ListUnpublishedPublicationsActionContract;
use App\Contracts\Actions\PublishPublicationActionContract;
use App\Contracts\Actions\SchedulePublicationActionContract;
use App\Contracts\Actions\UpdatePublicationActionContract;
use App\DTO\Publications\PublicationData;
use App\Http\Controllers\Controller;
use App\Http\Requests\SchedulePublicationRequest;
use App\Http\Requests\StorePublicationRequest;
use App\Http\Requests\UpdatePublicationRequest;
use App\Http\Resources\PublicationResource;
use App\Models\Publication;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicationController extends Controller
{
    public function show(Request $request, Publication $publication, RecordPublicationViewAction $recordView): PublicationResource
    {
        $this->authorize('view', $publication);
        $recordView($publication, $request->user(), $request->ip() ?? 'unknown', $request->userAgent() ?? 'unknown');
        return new PublicationResource($this->loadPublication($publication->fresh()));
    }

    public function store(StorePublicationRequest $request, CreatePublicationActionContract $create): \Illuminate\Http\JsonResponse
    {
        return (new PublicationResource($this->loadPublication($create($request->user(), PublicationData::fromRequest($request->validated(), $request->file('cover'), $request->file('attachments', []))))))->response()->setStatusCode(201);
    }

    public function update(UpdatePublicationRequest $request, Publication $publication, UpdatePublicationActionContract $update): PublicationResource
    {
        $this->authorize('update', $publication);
        return new PublicationResource($this->loadPublication($update($publication, PublicationData::fromRequest($request->validated(), $request->file('cover'), $request->file('attachments', [])))));
    }

    public function destroy(Publication $publication): \Illuminate\Http\Response
    {
        $this->authorize('delete', $publication); $publication->delete(); return response()->noContent();
    }

    public function publish(Publication $publication, PublishPublicationActionContract $publish): PublicationResource
    {
        $this->authorize('publish', $publication);
        return new PublicationResource($this->loadPublication($publish(request()->user(), $publication->load('event'))));
    }

    public function schedule(SchedulePublicationRequest $request, Publication $publication, SchedulePublicationActionContract $schedule): PublicationResource
    {
        $this->authorize('schedule', $publication);
        return new PublicationResource($this->loadPublication($schedule($publication, $request->validated('scheduled_at'))));
    }

    public function toggleLike(Publication $publication): PublicationResource
    {
        $like = $publication->likes()->where('user_id', request()->user()->id)->first();
        $like ? $like->delete() : $publication->likes()->create(['user_id' => request()->user()->id]);
        return new PublicationResource($this->loadPublication($publication->fresh()->loadCount('likes')->loadExists(['likes as liked_by_me' => fn ($query) => $query->where('user_id', request()->user()->id)])));
    }

    public function unpublished(Request $request, ListUnpublishedPublicationsActionContract $list): AnonymousResourceCollection
    {
        return PublicationResource::collection($list($request->user()));
    }

    private function loadPublication(Publication $publication): Publication
    {
        return $publication->load(['author', 'city.region', 'district', 'organization', 'event.weatherForecast', 'attachments'])->loadCount(['comments', 'likes', 'views as unique_views_count'])->loadExists(['likes as liked_by_me' => fn ($query) => $query->where('user_id', request()->user()?->id)]);
    }
}
