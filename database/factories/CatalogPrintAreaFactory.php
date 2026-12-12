<?php

namespace Database\Factories;

use App\Models\CatalogPrintArea;
use App\Models\CatalogProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CatalogPrintArea>
 */
class CatalogPrintAreaFactory extends Factory
{
    protected $model = CatalogPrintArea::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'catalog_product_id' => CatalogProduct::factory(),
            'printlet_id' => fake()->unique()->slug(2),
            'revision' => 1,
            'key' => 'front',
            'name' => 'Front',
        ];
    }
}
