<?php

namespace Database\Factories;

use App\Enums\ArtistApplicationStatus;
use App\Models\ArtistApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArtistApplication>
 */
class ArtistApplicationFactory extends Factory
{
    protected $model = ArtistApplication::class;

    public function definition(): array
    {
        $now = now();

        return [
            'user_id' => User::factory(),
            'active_user_id' => fn (array $attributes) => $attributes['user_id'],
            'status' => ArtistApplicationStatus::PENDING,
            'artist_display_name' => fake()->name(),
            'short_bio' => fake()->paragraph(3),
            'artistic_styles' => ['Contemporary', 'Minimalist'],
            'portfolio_links' => [
                ['platform' => 'Instagram', 'url' => 'https://instagram.com/'.fake()->userName()],
                ['platform' => 'Behance', 'url' => 'https://behance.net/'.fake()->userName()],
            ],
            'why_join_quirka' => fake()->paragraph(2),
            'sold_online_before' => true,
            'previous_sales_channels' => 'Instagram shop and local Cairo art markets',
            'marketplace_expectations' => fake()->paragraph(2),
            'policy_version' => (string) config('artist_application.policy_version', '2026-11-v1'),
            'policy_accepted_at' => $now,
            'accuracy_confirmed_at' => $now,
            'submitted_at' => $now,
        ];
    }

    public function underReview(): static
    {
        return $this->state(fn () => [
            'status' => ArtistApplicationStatus::UNDER_REVIEW,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'active_user_id' => null,
            'status' => ArtistApplicationStatus::APPROVED,
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(?int $cooldownDays = null): static
    {
        $days = $cooldownDays ?? (int) config('artist_application.reapplication_cooldown_days', 7);

        return $this->state(fn () => [
            'active_user_id' => null,
            'status' => ArtistApplicationStatus::REJECTED,
            'reviewed_at' => now(),
            'rejection_reason' => 'Portfolio does not currently align with Quirka archival print standards.',
            'reapply_eligible_at' => $days > 0 ? now()->addDays($days) : null,
        ]);
    }
}
