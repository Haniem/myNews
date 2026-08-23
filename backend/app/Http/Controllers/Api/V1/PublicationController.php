<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Actions\PublishPublicationActionContract;
use App\Actions\Publications\RecordPublicationViewAction;
use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePublicationRequest;
use App\Http\Resources\PublicationResource;
use App\Models\Publication;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Services\Publications\PublicationHtmlSanitizer;
use App\Models\City;

class PublicationController extends Controller
{
    public function show(Request $request, Publication $publication, RecordPublicationViewAction $recordView): PublicationResource
    {
        $this->authorize('view', $publication);
        $recordView($publication, auth('sanctum')->user(), $request->ip() ?? 'unknown', $request->userAgent() ?? 'unknown');
        return new PublicationResource($publication->fresh()->load(['author', 'city.region', 'district', 'organization', 'event.weatherForecast', 'attachments'])->loadCount(['comments', 'views as unique_views_count']));
    }

    public function store(StorePublicationRequest $request, PublicationHtmlSanitizer $sanitizer): PublicationResource
    {
        $data = $request->validated();
        $publication = DB::transaction(function () use ($request, $data, $sanitizer) {
            $eventData = $data['event'] ?? null;
            if ($eventData !== null && (!isset($eventData['latitude']) || !isset($eventData['longitude']))) {
                $city = City::query()->find($data['city_id']); $eventData['latitude'] = $city?->latitude ?? 0; $eventData['longitude'] = $city?->longitude ?? 0;
            }
            unset($data['event'], $data['cover'], $data['attachments']);
            $data['body_html'] = $sanitizer->sanitize($data['body_html'] ?? null);
            if ($request->hasFile('cover')) $data['cover_path'] = $request->file('cover')->store('publication-covers', 'public');
            $publication = $request->user()->publications()->create($data + ['status' => PublicationStatus::Draft]);
            if ($eventData !== null) $publication->event()->create($eventData);
            foreach ($request->file('attachments', []) as $file) {
                $mime = $file->getMimeType() ?: 'application/octet-stream';
                $kind = str_starts_with($mime, 'image/') ? 'image' : (str_starts_with($mime, 'video/') ? 'video' : 'file');
                $publication->attachments()->create(['path' => $file->store('publication-attachments', 'public'), 'original_name' => $file->getClientOriginalName(), 'mime_type' => $mime, 'kind' => $kind, 'size' => $file->getSize()]);
            }
            return $publication;
        });
        return new PublicationResource($publication->load(['author', 'city.region', 'district', 'organization', 'event', 'attachments'])->loadCount(['comments', 'views as unique_views_count']));
    }

    public function publish(Publication $publication, PublishPublicationActionContract $publish): PublicationResource
    {
        $this->authorize('publish', $publication);
        return new PublicationResource($publish(request()->user(), $publication->load('event')));
    }
}
