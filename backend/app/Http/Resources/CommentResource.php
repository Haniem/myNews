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
            'body' => $this->body,
            'author' => ['id' => $this->user->id, 'name' => $this->user->name],
            'images' => $this->images->map(fn ($image) => ['id' => $image->id, 'url' => url('/storage/'.$image->path), 'name' => $image->original_name]),
            'created_at' => $this->created_at,
        ];
    }
}
