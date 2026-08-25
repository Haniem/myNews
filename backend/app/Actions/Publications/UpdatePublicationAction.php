<?php
namespace App\Actions\Publications;

use App\Contracts\Actions\UpdatePublicationActionContract;
use App\DTO\Publications\PublicationData;
use App\Models\Publication;
use App\Services\Publications\PublicationHtmlSanitizer;
use Illuminate\Support\Facades\DB;

final class UpdatePublicationAction implements UpdatePublicationActionContract
{
    public function __construct(private PublicationHtmlSanitizer $sanitizer) {}
    public function __invoke(Publication $publication, PublicationData $data): Publication
    {
        return DB::transaction(function () use ($publication, $data) {
            $attributes = $data->attributes; $event = $attributes['event'] ?? null;
            unset($attributes['event'], $attributes['cover'], $attributes['attachments'], $attributes['scheduled_at']);
            if (array_key_exists('body_html', $attributes)) $attributes['body_html'] = $this->sanitizer->sanitize($attributes['body_html']);
            if ($data->cover) $attributes['cover_path'] = $data->cover->store('publication-covers', 'public');
            $publication->update($attributes);
            if ($event !== null) $publication->event()->updateOrCreate([], $event);
            foreach ($data->attachments as $file) {
                $mime = $file->getMimeType() ?: 'application/octet-stream';
                $publication->attachments()->create(['path' => $file->store('publication-attachments', 'public'), 'original_name' => $file->getClientOriginalName(), 'mime_type' => $mime, 'kind' => str_starts_with($mime, 'image/') ? 'image' : (str_starts_with($mime, 'video/') ? 'video' : 'file'), 'size' => $file->getSize()]);
            }
            return $publication;
        });
    }
}
