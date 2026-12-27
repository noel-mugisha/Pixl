<?php

namespace Database\Factories;

use App\Models\Follow;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Follow>
 */
class FollowFactory extends Factory
{
    public function definition(): array
    {
        return [
            'follower_profile_id' => Profile::factory(),
            'following_profile_id' => Profile::factory(),
        ];
    }
}
