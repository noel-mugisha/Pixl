<?php

use App\Models\Post;
use App\Models\Profile;
use App\Models\User;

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
        ->and($replies)->each(fn ($post) => $post->parent_id === $post->id);
});
