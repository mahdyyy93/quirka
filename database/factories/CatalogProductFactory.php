<?php

namespace Database\Factories;

use App\Models\CatalogProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CatalogProduct>
 */
class CatalogProductFactory extends Factory
{
    protected $model = CatalogProduct::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'printlet_id' => fake()->uuid(),
            'revision' => 1,
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'status' => 'active',
            'requires_phone_model' => false,
            'phone_models' => null,
            'is_enabled' => true,
        ];
    }

    public function disabled(): static
    {
        return $this->state(['is_enabled' => false]);
    }

    public function retired(): static
    {
        return $this->state(['status' => 'retired']);
    }

    public function requiringPhoneModel(): static
    {
        return $this->state([
            'requires_phone_model' => true,
            'phone_models' => ['iPhone 15', 'Galaxy S24'],
        ]);
    }
}
