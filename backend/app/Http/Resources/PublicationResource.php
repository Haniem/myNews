<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'title' => $this->title,
            'body' => $this->body,
            'body_html' => $this->body_html,
            'cover_url' => $this->cover_path ? url('/storage/'.$this->cover_path) : null,
            'category' => $this->category,
            'is_pinned' => $this->is_pinned,
            'comments_enabled' => $this->comments_enabled,
            'published_at' => $this->published_at,
            'scheduled_at' => $this->scheduled_at,
            'views_count' => $this->views_count,
            'likes_count' => $this->whenCounted('likes'),
            'liked_by_me' => $this->when(isset($this->liked_by_me), (bool) $this->liked_by_me),
            'unique_views_count' => $this->when(isset($this->unique_views_count), $this->unique_views_count),
            'author' => ['id' => $this->author->id, 'name' => $this->author->name],
            'city' => ['id' => $this->city->id, 'name' => $this->city->name, 'region' => $this->city->region->name],
            'district' => $this->whenLoaded('district', fn () => $this->district ? ['id' => $this->district->id, 'name' => $this->district->name] : null),
            'organization' => $this->whenLoaded('organization', fn () => $this->organization ? ['id' => $this->organization->id, 'name' => $this->organization->name] : null),
            'event' => $this->whenLoaded('event'),
            'comments_count' => $this->whenCounted('comments'),
            'attachments' => $this->whenLoaded('attachments', fn () => $this->attachments->map(fn ($file) => ['id' => $file->id, 'name' => $file->original_name, 'mime_type' => $file->mime_type, 'kind' => $file->kind, 'size' => $file->size, 'url' => url('/storage/'.$file->path)])),
        ];
    }
}
