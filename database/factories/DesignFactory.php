<?php

namespace Database\Factories;

use App\Enums\DesignStatus;
use App\Models\Design;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Design>
 */
class DesignFactory extends Factory
{
    protected $model = Design::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'original_path' => 'designs/'.fake()->uuid().'.png',
            'preview_path' => 'design-previews/'.fake()->uuid().'.jpg',
            'mime' => 'image/png',
            'width' => 3000,
            'height' => 4000,
            'bytes' => 1_000_000,
            'rights_attested_at' => now(),
            'status' => DesignStatus::APPROVED,
            'artwork_status' => 'not_uploaded',
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => DesignStatus::DRAFT]);
    }

    public function submitted(): static
    {
        return $this->state(['status' => DesignStatus::SUBMITTED]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => DesignStatus::REJECTED, 'rejection_reason' => 'Not suitable.']);
    }
}
