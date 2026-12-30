<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\Profile;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create profiles and posts
        $profiles = Profile::factory()->count(15)->create();

        foreach ($profiles as $profile) {
            Post::factory()->count(4)->create([
                'profile_id' => $profile->id,
            ]);
        }

        // Allow profiles to follow each other
        foreach ($profiles as $profile) {
            $toFollow = $profiles->except($profile->id)->random(random_int(3, 5));

            foreach ($toFollow as $profileToFollow) {
                $profile->follow($profileToFollow);
            }
        }

        // Create likes on posts
        $posts = Post::all();

        foreach ($posts as $post) {
            $likingProfiles = $profiles->random(random_int(1, 5));

            foreach ($likingProfiles as $likingProfile) {
                $likingProfile->like($post);
            }
        }

        // Create reposts
        foreach ($posts as $post) {
            $repostingProfiles = $profiles->except($post->profile_id)->random(random_int(1, 3));

            foreach ($repostingProfiles as $repostingProfile) {
                Post::repost($repostingProfile, $post, random_int(0, 1) ? 'Great Post! ' : null);
            }
        }

        // Create replies for our posts
        $postsToGiveReplies = $posts->random(10);
        foreach ($postsToGiveReplies as $originalPost) {
            $replyingProfiles = $profiles->except($originalPost->profile_id)->random(random_int(1, 3));

            foreach ($replyingProfiles as $profile) {
                Post::reply($profile, $originalPost, fake()->paragraph());
            }
        }
    }
}
