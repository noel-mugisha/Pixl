<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

class PostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory(),
            'parent_id' => null,
            'content' => $this->faker->paragraph(),
        ];
    }

    public function withRePlies(int $count = 3): static
    {
        return $this->afterCreating(function (Post $post) use ($count) {
            $post->replies()->saveMany(
                Post::factory()->count($count)->make([
                    'parent_id' => $post->id,
                ])
            );
        });
    }
}
