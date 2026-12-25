<?php

namespace App\Services\Pricing;

use App\Models\CatalogVariant;
use App\Models\Listing;
use App\Models\ListingVariant;

/**
 * Copies the admin's print cost of a catalog size onto the listings that sell it. The cost covers
 * one print area (any technique): listings with more areas are costed by hand, and a cost typed for
 * a listing is never overwritten.
 */
class CatalogCosts
{
    public function __construct(private readonly RepriceListing $repricer) {}

    public function applyToListing(Listing $listing): void
    {
        if ($listing->printAreas()->count() !== 1) {
            return;
        }

        $variants = $listing->variants()->with('catalogVariant')->get()->filter(
            fn (ListingVariant $variant) => $variant->catalogVariant->print_cost !== null
                && ($variant->print_cost === null || $variant->cost_source === ListingVariant::COST_SOURCE_CATALOG)
        );

        if ($variants->isEmpty()) {
            return;
        }

        foreach ($variants as $variant) {
            $variant->update([
                'print_cost' => $variant->catalogVariant->print_cost,
                'cost_source' => ListingVariant::COST_SOURCE_CATALOG,
                'cost_quoted_at' => now(),
            ]);
        }

        $this->repricer->reprice($listing);
    }

    public function applyToVariant(CatalogVariant $catalogVariant): void
    {
        Listing::whereIn('id', ListingVariant::where('catalog_variant_id', $catalogVariant->id)->select('listing_id'))
            ->get()
            ->each(fn (Listing $listing) => $this->applyToListing($listing));
    }
}
