<?php

namespace Database\Factories;

use App\Models\DiscountCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiscountCode>
 */
class DiscountCodeFactory extends Factory
{
    /**
     * A platform code for 10% off.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('CODE####')),
            'artist_id' => null,
            'type' => DiscountCode::TYPE_PERCENT,
            'value' => 10,
            'max_per_customer' => 1,
            'is_active' => true,
        ];
    }

    public function forArtist(User $artist): static
    {
        return $this->state(fn () => ['artist_id' => $artist->id]);
    }

    public function fixed(float $amount): static
    {
        return $this->state(fn () => ['type' => DiscountCode::TYPE_FIXED, 'value' => $amount]);
    }

    public function percent(float $percent): static
    {
        return $this->state(fn () => ['type' => DiscountCode::TYPE_PERCENT, 'value' => $percent]);
    }
}
