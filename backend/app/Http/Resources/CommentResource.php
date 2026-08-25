<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'body' => $this->body,
            'author' => ['id' => $this->user->id, 'name' => $this->user->name],
            'images' => $this->images->map(fn ($image) => ['id' => $image->id, 'url' => url('/storage/'.$image->path), 'name' => $image->original_name]),
            'likes_count' => $this->whenCounted('likes'),
            'liked_by_me' => $this->when(isset($this->liked_by_me), (bool) $this->liked_by_me),
            'replies' => CommentResource::collection($this->whenLoaded('replies')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
