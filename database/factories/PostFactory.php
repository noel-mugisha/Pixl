<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory(),
            'parent_id' => null,
            'repost_of_id' => null,
            'content' => $this->faker->paragraph(),
        ];
    }

    public function withReplies(int $count = 3): static
    {
        return $this->has(
            Post::factory()->count($count),
            'replies'
        );
    }

    public function repost(Post $originalPost): static
    {
        return $this->state([
            'repost_of_id' => $originalPost->getKey(),
            'content' => null,
        ]);
    }

    public function quotePost(
        Post $originalPost,
        ?string $content = null
    ): static {
        return $this->state(fn (array $attributes) => [
            'repost_of_id' => $originalPost->getKey(),
            'content' => $content ?? $this->faker->realText(200),
        ]);
    }
}
