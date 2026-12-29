<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded(['id'])]
class Post extends Model
{
    use HasFactory;

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function repostOf(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'repost_of_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Post::class, 'parent_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class, 'post_id');
    }

    public function reposts(): HasMany
    {
        return $this->hasMany(Post::class, 'repost_of_id');
    }

    public static function publish(Profile $profile, string $content): self
    {
        return static::create([
            'profile_id' => $profile->id,
            'content' => $content,
        ]);
    }

    public static function reply(Profile $profile, Post $originalPost, string $content): self
    {
        return static::create([
            'profile_id' => $profile->id,
            'parent_id' => $originalPost->id,
            'content' => $content,
        ]);
    }

    public static function repost(Profile $profile, Post $originalPost, ?string $content = null): self
    {
        return static::firstOrcreate([
            'profile_id' => $profile->id,
            'repost_of_id' => $originalPost->id,
            'content' => $content,
        ]);
    }

    public static function removeRepost(Profile $profile, Post $originalPost): bool
    {
        $repost = static::query()
            ->where('profile_id', $profile->id)
            ->where('repost_of_id', $originalPost->id)
            ->first();

        return $repost?->delete() ?? false;
    }

    #[Scope]
    protected function withStats(Builder $query): void
    {
        $query->with('profile')
            ->withCount([
                'likes', 'reposts', 'replies',
            ]);
    }
}
