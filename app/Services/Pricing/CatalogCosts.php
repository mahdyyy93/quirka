<?php

namespace App\Services\Pricing;

use App\Models\CatalogTechnique;
use App\Models\CatalogVariant;
use App\Models\Listing;
use App\Models\ListingPrintArea;
use App\Models\ListingVariant;

/**
 * Prices listings from the catalog: a size's base cost (the blank product, entered by an admin)
 * plus the printing price of every print area the design uses (from Printlet, or entered by an
 * admin when Printlet gives none). A cost typed for one listing on Cost exceptions is never overwritten.
 */
class CatalogCosts
{
    public function __construct(private readonly RepriceListing $repricer) {}

    /**
     * Catalog cost of one size of a listing, or null while a base cost or printing price is missing.
     */
    public function costOf(ListingVariant $variant): ?float
    {
        $base = $variant->catalogVariant->print_cost;
        $areas = $variant->listing->printAreas;

        if ($base === null || $areas->isEmpty()) {
            return null;
        }

        $printing = 0.0;
        foreach ($areas as $area) {
            $price = $area->technique?->printPrice();

            if ($price === null) {
                return null;
            }

            $printing += $price;
        }

        return round((float) $base + $printing, 2);
    }

    public function applyToListing(Listing $listing): void
    {
        $listing->load(['printAreas.technique', 'variants.catalogVariant']);
        $changed = false;

        foreach ($listing->variants as $variant) {
            if ($variant->print_cost !== null && $variant->cost_source !== ListingVariant::COST_SOURCE_CATALOG) {
                continue;
            }

            $variant->setRelation('listing', $listing);
            $cost = $this->costOf($variant);

            if ($cost === null || ($variant->print_cost !== null && (float) $variant->print_cost === $cost)) {
                continue;
            }

            $variant->update([
                'print_cost' => $cost,
                'cost_source' => ListingVariant::COST_SOURCE_CATALOG,
                'cost_quoted_at' => now(),
            ]);
            $changed = true;
        }

        if ($changed) {
            $this->repricer->reprice($listing);
        }
    }

    public function applyToVariant(CatalogVariant $catalogVariant): void
    {
        Listing::whereIn('id', ListingVariant::where('catalog_variant_id', $catalogVariant->id)->select('listing_id'))
            ->get()
            ->each(fn (Listing $listing) => $this->applyToListing($listing));
    }

    public function applyToTechnique(CatalogTechnique $technique): void
    {
        Listing::whereIn('id', ListingPrintArea::where('catalog_technique_id', $technique->id)->select('listing_id'))
            ->get()
            ->each(fn (Listing $listing) => $this->applyToListing($listing));
    }
}
