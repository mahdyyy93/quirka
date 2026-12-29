<?php

namespace Database\Factories;

use App\Enums\ContactChannel;
use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    /**
     * An open message from a guest who prefers email.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => null,
            'preferred_channel' => ContactChannel::EMAIL,
            'message' => fake()->paragraph(),
        ];
    }

    public function viaWhatsApp(string $phone = '+201012345678'): static
    {
        return $this->state(fn () => ['preferred_channel' => ContactChannel::WHATSAPP, 'phone' => $phone]);
    }

    public function handled(): static
    {
        return $this->state(fn () => ['handled_at' => now()]);
    }
}
