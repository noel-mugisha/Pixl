<?php

use App\Exceptions\FollowingBehaviorException;
use App\Models\Follow;
use App\Models\Like;
use App\Models\Post;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\QueryException;

it('creates a correct user with factory', function () {
    $users = User::factory()->count(5)->create();

    expect($users)->toHaveCount(5)->each(fn ($user) => $user->id);
    $users->each(fn (User $user) => $this->assertModelExists($user));
});

it('creates a profile for a specific user', function () {
    $user = User::factory()->create();

    $profile = Profile::factory()->create(['user_id' => $user->id]);

    expect($profile->user->id)->toBe($user->id);
    $this->assertDatabaseCount('profiles', 1);
    $this->assertDatabaseHas('profiles', ['user_id' => $user->id]);
});

it('creates posts for a specific profile', function () {
    $profile = Profile::factory()->create();

    $postsWithNoParents = Post::factory()->count(5)->create(['profile_id' => $profile->id]);

    $this->assertDatabaseCount('posts', 5);
    expect($postsWithNoParents)->each(fn ($post) => $post->profile_id->toBe($profile->id))
        ->and($profile->topLevelPosts()->count())->toBe(5);
});

it('creates posts for a profile with replies', function () {
    $profile = Profile::factory()->create();

    $post = Post::factory()->withRePlies(5)->create(['profile_id' => $profile->id]);

    $replies = $post->replies;

    $this->assertDatabaseCount('posts', 6);
    expect($profile->topLevelPosts()->count())->toBe(1)
        ->and($replies->count())->toBe(5)
        ->and($replies)->each(fn ($reply) => $reply->parent_id->toBe($post->id));
});

it('creates a like with valid profile and post by default', function () {
    $like = Like::factory()->create();

    $this->assertModelExists($like);
    $this->assertModelExists($like->profile);
    $this->assertModelExists($like->post);
});

it('associates a like with its selected profile and post', function () {
    $profile = Profile::factory()->create();
    $post = Post::factory()->for($profile)->create();

    $like = Like::factory()
        ->for($profile, 'profile')
        ->for($post, 'post')
        ->create();

    $this->assertModelExists($like);
    expect($like->profile->is($profile))->toBeTrue()
        ->and($like->post->is($post))->toBeTrue()
        ->and($profile->likes()->whereKey($like->getKey())->exists())->toBeTrue()
        ->and($post->likes()->whereKey($like->getKey())->exists())->toBeTrue();
});

it('rejects duplicate likes for the same profile and post', function () {
    $profile = Profile::factory()->create();
    $post = Post::factory()->for($profile)->create();
    $likeFactory = Like::factory()
        ->for($profile, 'profile')
        ->for($post, 'post');

    $likeFactory->create();

    expect(fn () => $likeFactory->create())->toThrow(QueryException::class);
    $this->assertDatabaseCount('likes', 1);
});

it('creates a follow with valid profiles by default', function () {
    $follow = Follow::factory()->create();

    $this->assertModelExists($follow);
    $this->assertModelExists($follow->follower);
    $this->assertModelExists($follow->following);
});

it('associates a follow with its selected follower and following profiles', function () {
    $follower = Profile::factory()->create();
    $following = Profile::factory()->create();

    $follow = Follow::factory()
        ->for($follower, 'follower')
        ->for($following, 'following')
        ->create();

    $this->assertModelExists($follow);
    expect($follow->follower->is($follower))->toBeTrue()
        ->and($follow->following->is($following))->toBeTrue()
        ->and($following->followers()->whereKey($follower->getKey())->exists())->toBeTrue()
        ->and($follower->following()->whereKey($following->getKey())->exists())->toBeTrue();
});

it('rejects duplicate follows for the same profile pair', function () {
    $follower = Profile::factory()->create();
    $following = Profile::factory()->create();
    $followFactory = Follow::factory()
        ->for($follower, 'follower')
        ->for($following, 'following');

    $followFactory->create();

    expect(fn () => $followFactory->create())->toThrow(QueryException::class);
    $this->assertDatabaseCount('follows', 1);
});

it('sets pivot timestamps when either follow relationship attaches profiles', function () {
    $follower = Profile::factory()->create();
    $following = Profile::factory()->create();
    $follower->following()->attach($following->getKey());

    $otherFollower = Profile::factory()->create();
    $otherFollowing = Profile::factory()->create();
    $otherFollowing->followers()->attach($otherFollower->getKey());

    $followingPivot = $follower->following()->first()->pivot;
    $followersPivot = $otherFollowing->followers()->first()->pivot;

    expect($followingPivot->created_at)->not->toBeNull()
        ->and($followingPivot->updated_at)->not->toBeNull()
        ->and($followersPivot->created_at)->not->toBeNull()
        ->and($followersPivot->updated_at)->not->toBeNull();
});

it('creates a repost of an existing post', function () {
    $originalPost = Post::factory()->create();

    $repost = Post::factory()
        ->repost($originalPost)
        ->create();

    $this->assertModelExists($repost);

    expect($repost->repost_of_id)->toBe($originalPost->id)
        ->and($repost->content)->toBeNull()
        ->and($repost->id)->not->toBe($originalPost->id);

    $this->assertDatabaseCount('posts', 2);

    $this->assertDatabaseHas('posts', [
        'id' => $repost->id,
        'repost_of_id' => $originalPost->id,
        'content' => null,
    ]);
});

it('creates a quote post with custom content', function () {
    $originalPost = Post::factory()->create();
    $quoteContent = 'I completely agree with this post!';

    $quotePost = Post::factory()
        ->quotePost($originalPost, $quoteContent)
        ->create();

    $this->assertModelExists($quotePost);

    expect($quotePost->repost_of_id)->toBe($originalPost->id)
        ->and($quotePost->content)->toBe($quoteContent)
        ->and($quotePost->id)->not->toBe($originalPost->id);

    $this->assertDatabaseCount('posts', 2);

    $this->assertDatabaseHas('posts', [
        'id' => $quotePost->id,
        'repost_of_id' => $originalPost->id,
        'content' => $quoteContent,
    ]);
});

it('generates content when creating a quote post without custom content', function () {
    $originalPost = Post::factory()->create();

    $quotePost = Post::factory()
        ->quotePost($originalPost)
        ->create();

    expect($quotePost->repost_of_id)->toBe($originalPost->id)
        ->and($quotePost->content)->toBeString()
        ->and($quotePost->content)->not->toBeEmpty();
});

it('prevents duplicate reposts', function () {
    $profile = Profile::factory()->create();

    $originalPost = Post::factory()->create();

    $postFactory = Post::factory()->state([
        'profile_id' => $profile->id,
        'repost_of_id' => $originalPost->id,
        'content' => null,
    ]);

    $postFactory->create();

    expect(fn () => $postFactory->create())->toThrow(QueryException::class);

    $this->assertDatabaseCount('posts', 2);

});

it('allows a profile to only repost once a specific post', function () {
    $profile = Profile::factory()->create();
    $originalPost = Post::factory()->create();

    Post::repost($profile, $originalPost);
    Post::repost($profile, $originalPost);

    $this->assertDatabaseCount('posts', 2);
});

it('prevents a profile to follow itself', function () {
    $profile = Profile::factory()->create();

    expect(fn () => $profile->follow($profile))->toThrow(FollowingBehaviorException::class);
    $this->assertDatabaseCount('follows', 0);
});

it('allows unfollowing a profile', function () {
    $profile = Profile::factory()->create();
    $profileToFollow = Profile::factory()->create();

    $profile->follow($profileToFollow);

    expect($profile->unfollow($profileToFollow))->toBeTrue();
    $this->assertDatabaseCount('follows', 0);
});

it('allows a profile to like a post', function () {
    $profile = Profile::factory()->create();
    $post = Post::factory()->create();

    $like = $profile->like($post);

    $this->assertDatabaseCount('likes', 1);
    $this->assertDatabaseHas('likes', [
        'id' => $like->id,
        'profile_id' => $profile->id,
        'post_id' => $post->id,
    ]);
});

it('allows a profile to unlike a liked post', function () {
    $profile = Profile::factory()->create();
    $postToLike = Post::factory()->create();

    $profile->like($postToLike);

    expect($profile->unlike($postToLike))->toBeTrue();
    $this->assertDatabaseCount('likes', 0);
});

it('allows a profile to unlike a post that was not liked', function () {
    $profile = Profile::factory()->create();

    $likedPost = Post::factory()->create();
    $profile->like($likedPost);

    $unlikedPost = Post::factory()->create();

    expect($profile->unlike($likedPost))->toBeTrue()
        ->and($profile->unlike($unlikedPost))->toBeFalse();

    $this->assertDatabaseCount('likes', 0);
});
