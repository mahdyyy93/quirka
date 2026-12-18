<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'address' => fake()->address(),
        ];
    }

    /**
     * A customer who already proved this phone with a WhatsApp code, so COD checkout skips it.
     */
    public function withVerifiedPhone(string $phone = '+201012345678'): static
    {
        return $this->state(fn () => ['phone' => $phone, 'phone_verified_at' => now()]);
    }
}
