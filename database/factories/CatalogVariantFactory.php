<?php

namespace Database\Factories;

use App\Models\CatalogProduct;
use App\Models\CatalogVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CatalogVariant>
 */
class CatalogVariantFactory extends Factory
{
    protected $model = CatalogVariant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'catalog_product_id' => CatalogProduct::factory(),
            'printlet_id' => fake()->uuid(),
            'revision' => 1,
            'sku' => strtoupper(fake()->bothify('SKU-####-??')),
            'label' => fake()->randomElement(['Small', 'Medium', 'Large']),
            'available' => true,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
