<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'email' => $this->when($request->user()?->is($this->resource), $this->email), 'role' => $this->role->value, 'avatar_url' => $this->avatar_path ? url('/storage/'.$this->avatar_path) : null, 'bio' => $this->bio, 'phone' => $this->when($request->user()?->is($this->resource), $this->phone), 'telegram' => $this->telegram, 'website' => $this->website, 'regions' => $this->whenLoaded('regions'), 'cities' => $this->whenLoaded('cities')];
    }
}
