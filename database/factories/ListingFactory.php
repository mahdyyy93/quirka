<?php

namespace Database\Factories;

use App\Models\CatalogProduct;
use App\Models\Design;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Listing>
 */
class ListingFactory extends Factory
{
    protected $model = Listing::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'design_id' => Design::factory(),
            'catalog_product_id' => CatalogProduct::factory(),
            'is_active' => true,
        ];
    }
}
