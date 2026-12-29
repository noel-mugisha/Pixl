<?php

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Post */
class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'content' => $this->content,
            'created_at' => $this->created_at->diffForHumans(),
            'likes_count' => $this->whenCounted('likes'),
            'replies_count' => $this->whenCounted('replies'),
            'reposts_count' => $this->whenCounted('reposts'),
            'profile' => new ProfileResource($this->whenLoaded('profile')),
            'replies' => PostResource::collection($this->whenLoaded('replies')),
            'repostOf' => new PostResource($this->whenLoaded('repostOf')),
            'reposts' => PostResource::collection($this->whenLoaded('reposts')),
            'likes' => LikeResource::collection($this->whenLoaded('likes')),
        ];
    }
}
