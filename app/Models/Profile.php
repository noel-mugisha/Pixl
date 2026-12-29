<?php

namespace App\Models;

use App\Exceptions\FollowingBehaviorException;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded(['id'])]
class Profile extends Model
{
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'profile_id');
    }

    public function publishedPosts(): HasMany
    {
        return $this->posts()
            ->whereNull('parent_id')
            ->whereNull('repost_of_id');
    }

    public function replies(): HasMany
    {
        return $this->posts()
            ->whereNotNull('parent_id');
    }

    public function reposts(): HasMany
    {
        return $this->posts()
            ->whereNotNull('repost_of_id');
    }

    public function topLevelPosts(): HasMany
    {
        return $this->hasMany(Post::class)->whereNull('parent_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(Like::class, 'profile_id');
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(
            Profile::class,
            'follows',
            'following_profile_id',
            'follower_profile_id'
        )->withTimestamps();
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(
            Profile::class,
            'follows',
            'follower_profile_id',
            'following_profile_id'
        )->withTimestamps();
    }

    public function follow(Profile $following): void
    {
        if ($following->id === $this->id) {
            throw new FollowingBehaviorException('A profile cannot follow itself');
        }

        $this->following()->syncWithoutDetaching($following->id);
    }

    public function unfollow(Profile $following): bool
    {
        return $this->following()->detach($following->id) > 0;
    }

    public function like(Post $post): Like
    {
        return $this->likes()->firstOrCreate(['post_id' => $post->id]);
    }

    public function unlike(Post $post): bool
    {
        return $this->likes()->where('post_id', $post->id)->delete() > 0;
    }

    public function timelinePosts(): HasMany
    {
        return $this->topLevelPosts()
            ->withStats()
            ->with('repostOf', fn ($q) => $q->withStats())
            ->latest();
    }
}
