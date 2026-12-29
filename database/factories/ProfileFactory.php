<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $handle = fake()->unique()->userName();

        return [
            'user_id' => User::factory(),
            'display_name' => fake()->name(),
            'handle' => $handle,
            'bio' => fake()->text(),
            'avatar_url' => "https://api.dicebear.com/11.x/thumbs/svg?seed={$handle}",
            'cover_url' => "https://picsum.photos/seed/{$handle}/1400/640",
        ];
    }
}
