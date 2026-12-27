<?php

namespace App\Models;

use Database\Factories\LikeFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded(['id'])]
class Like extends Model
{
    /** @use HasFactory<LikeFactory> */
    use HasFactory;

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    //    public static function createLike(Profile $profile, Post $post): self
    //    {
    //        return static::firstOrCreate([
    //            'profile_id' => $profile->id,
    //            'post_id' => $post->id,
    //        ]);
    //    }
    //
    //    public static function removeLike(Profile $profile, Post $post): bool
    //    {
    //        $like = static::query()
    //            ->where('profile_id', $profile->id)
    //            ->where('post_id', $post->id)
    //            ->first();
    //
    //        return $like?->delete() ?? false;
    //    }
}
