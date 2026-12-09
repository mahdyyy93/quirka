<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use WeakMap;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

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
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Roles requested through a `role` attribute, applied after the user is created.
     *
     * @var WeakMap<User, string>|null
     */
    protected static ?WeakMap $pendingRoles = null;

    /**
     * Allow `User::factory()->create(['role' => 'artist'])`: the role is assigned as a Spatie role,
     * since there is no `role` column.
     */
    public function configure(): static
    {
        static::$pendingRoles ??= new WeakMap;

        return $this->afterMaking(function (User $user) {
            if (array_key_exists('role', $user->getAttributes())) {
                static::$pendingRoles[$user] = $user->getAttributes()['role'];
                unset($user->role);
            }
        })->afterCreating(function (User $user) {
            if (isset(static::$pendingRoles[$user])) {
                $user->assignSingleRole(static::$pendingRoles[$user]);
                unset(static::$pendingRoles[$user]);
            }
        });
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => 'admin']);
    }

    public function artist(): static
    {
        return $this->state(fn () => ['role' => 'artist']);
    }

    public function customer(): static
    {
        return $this->state(fn () => ['role' => 'customer']);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
