<?php

namespace Tests\Support;

use App\Models\CatalogPrintArea;
use App\Models\CatalogProduct;
use App\Models\CatalogTechnique;
use App\Models\CatalogVariant;
use App\Models\Design;
use App\Models\Listing;
use App\Models\ListingVariant;
use App\Models\User;

trait CreatesListings
{
    /**
     * Build a live listing: approved design, enabled catalog product, one print area and priced variants.
     *
     * @param  array<int, array{0: string, 1: float, 2: float}>  $variantDefs  [label, print_cost, price]
     * @param  array<string, mixed>  $listingAttributes
     * @return array{0: Listing, 1: array<int, ListingVariant>}
     */
    protected function makeLiveListing(array $variantDefs = [['A4', 100.0, 155.0]], ?User $artist = null, array $listingAttributes = [], ?CatalogProduct $product = null): array
    {
        $artist ??= User::factory()->create(['role' => 'artist']);
        $product ??= CatalogProduct::factory()->create();

        $area = CatalogPrintArea::factory()->create(['catalog_product_id' => $product->id]);
        $technique = CatalogTechnique::factory()->create(['catalog_print_area_id' => $area->id]);

        $design = Design::factory()->create(['user_id' => $artist->id]);
        $listing = Listing::factory()->create(array_merge([
            'design_id' => $design->id,
            'catalog_product_id' => $product->id,
        ], $listingAttributes));

        $listing->printAreas()->create([
            'catalog_print_area_id' => $area->id,
            'catalog_technique_id' => $technique->id,
            'placement_preset' => 'center',
        ]);

        $variants = [];
        foreach ($variantDefs as [$label, $cost, $price]) {
            $catalogVariant = CatalogVariant::factory()->create(['catalog_product_id' => $product->id, 'label' => $label]);
            $variants[] = ListingVariant::factory()->create([
                'listing_id' => $listing->id,
                'catalog_variant_id' => $catalogVariant->id,
                'print_cost' => $cost,
                'price' => $price,
            ]);
        }

        return [$listing->fresh(), $variants];
    }
}
