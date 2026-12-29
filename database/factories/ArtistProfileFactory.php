<?php

namespace Database\Factories;

use App\Models\ArtistProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArtistProfile>
 */
class ArtistProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'handle' => 'artist-'.fake()->unique()->numberBetween(1000, 999999),
            'bio' => fake()->sentence(12),
            'location' => fake()->randomElement(['Cairo', 'Alexandria', 'Giza']),
            'portfolio_links' => [['platform' => 'Instagram', 'url' => 'https://instagram.com/'.fake()->userName()]],
        ];
    }
}
