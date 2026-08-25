<?php
namespace App\Actions\Publications;

use App\Contracts\Actions\CreatePublicationActionContract;
use App\DTO\Publications\PublicationData;
use App\Enums\PublicationStatus;
use App\Models\City;
use App\Models\Publication;
use App\Models\User;
use App\Services\Publications\PublicationHtmlSanitizer;
use Illuminate\Support\Facades\DB;

final class CreatePublicationAction implements CreatePublicationActionContract
{
    public function __construct(private PublicationHtmlSanitizer $sanitizer) {}
    public function __invoke(User $author, PublicationData $data): Publication
    {
        return DB::transaction(function () use ($author, $data) {
            $attributes = $data->attributes;
            $event = $attributes['event'] ?? null;
            unset($attributes['event'], $attributes['cover'], $attributes['attachments'], $attributes['scheduled_at']);
            $attributes['body_html'] = $this->sanitizer->sanitize($attributes['body_html'] ?? null);
            if ($data->cover) $attributes['cover_path'] = $data->cover->store('publication-covers', 'public');
            $publication = $author->publications()->create($attributes + ['status' => PublicationStatus::Draft]);
            $this->saveEvent($publication, $event, (int) $attributes['city_id']);
            $this->saveAttachments($publication, $data->attachments);
            return $publication;
        });
    }
    private function saveEvent(Publication $publication, ?array $event, int $cityId): void
    {
        if ($event === null) return;
        if (! isset($event['latitude'], $event['longitude'])) {
            $city = City::query()->find($cityId);
            $event['latitude'] = $city?->latitude ?? 0; $event['longitude'] = $city?->longitude ?? 0;
        }
        $publication->event()->create($event);
    }
    private function saveAttachments(Publication $publication, array $files): void
    {
        foreach ($files as $file) {
            $mime = $file->getMimeType() ?: 'application/octet-stream';
            $kind = str_starts_with($mime, 'image/') ? 'image' : (str_starts_with($mime, 'video/') ? 'video' : 'file');
            $publication->attachments()->create(['path' => $file->store('publication-attachments', 'public'), 'original_name' => $file->getClientOriginalName(), 'mime_type' => $mime, 'kind' => $kind, 'size' => $file->getSize()]);
        }
    }
}
