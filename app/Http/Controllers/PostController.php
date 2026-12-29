<?php

namespace App\Http\Controllers;

use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Models\Profile;

class PostController extends Controller
{
    public function show(Profile $profile, Post $post)
    {
        $post->load([
            'profile',
            'replies' => fn ($q) => $q
                ->withStats()
                ->with('parent.profile')
                ->oldest(),
        ])->loadCount([
            'likes',
            'replies',
            'reposts',
        ]);

        return new PostResource($post);
    }
}
