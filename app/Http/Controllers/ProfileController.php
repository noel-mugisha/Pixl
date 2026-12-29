<?php

namespace App\Http\Controllers;

use App\Http\Resources\PostResource;
use App\Http\Resources\ProfileResource;
use App\Models\Profile;

class ProfileController extends Controller
{
    public function show(Profile $profile)
    {
        $profile->loadCount(['followers', 'following', 'publishedPosts', 'replies', 'reposts']);

        return new ProfileResource($profile);
    }

    public function profilePosts(Profile $profile)
    {
        $posts = $profile->timelinePosts()->paginateFromRequest();

        return PostResource::collection($posts);
    }
}
