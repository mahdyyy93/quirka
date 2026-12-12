<?php

namespace Database\Factories;

use App\Models\CatalogVariant;
use App\Models\Listing;
use App\Models\ListingVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ListingVariant>
 */
class ListingVariantFactory extends Factory
{
    protected $model = ListingVariant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'catalog_variant_id' => CatalogVariant::factory(),
            'print_cost' => 150.00,
            'price' => 300.00,
            'artist_profit' => 100.00,
            'platform_cut' => 40.00,
            'platform_fixed_fee' => 10.00,
            'cost_source' => ListingVariant::COST_SOURCE_MANUAL,
            'is_active' => true,
        ];
    }

    public function unpriced(): static
    {
        return $this->state([
            'print_cost' => null,
            'price' => null,
            'artist_profit' => null,
            'platform_cut' => null,
            'platform_fixed_fee' => null,
        ]);
    }
}
