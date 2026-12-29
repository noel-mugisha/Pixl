<?php

namespace App\Http\Resources;

use App\Models\Like;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Like */
class LikeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'created_at' => $this->created_at->diffForHumans(),
            'post' => new PostResource($this->whenLoaded('post')),
            'profile' => new ProfileResource($this->whenLoaded('profile')),
        ];
    }
}
