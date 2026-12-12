<?php

namespace App\Services\Listings;

use App\Models\CatalogPrintArea;
use App\Models\CatalogProduct;
use App\Models\CatalogTechnique;
use App\Models\Design;
use App\Models\Listing;
use App\Models\PricingSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ListingService
{
    public const MAX_PRINT_AREAS = 10;

    /**
     * Offer a design on a catalog product.
     *
     * Only catalog-provided print areas, techniques and placement presets are accepted: no
     * coordinates, scaling or rotation. Profit limits are enforced here, never by the client.
     *
     * @param  array<int, array{print_area_id: int, technique_id: int, placement_preset: string}>  $areas
     */
    public function create(Design $design, CatalogProduct $product, array $areas, ?float $minProfit = null, ?float $maxProfit = null): Listing
    {
        if (! $product->isSellable()) {
            throw ValidationException::withMessages(['catalog_product_id' => 'This product is not available for new listings.']);
        }

        if (Listing::where('design_id', $design->id)->where('catalog_product_id', $product->id)->exists()) {
            throw ValidationException::withMessages(['catalog_product_id' => 'This design is already listed on that product.']);
        }

        $this->validateAreas($product, $areas);
        $this->validateProfitRange($minProfit, $maxProfit);

        return DB::transaction(function () use ($design, $product, $areas, $minProfit, $maxProfit) {
            $listing = Listing::create([
                'design_id' => $design->id,
                'catalog_product_id' => $product->id,
                'artist_min_profit' => $minProfit,
                'artist_max_profit' => $maxProfit,
            ]);

            foreach ($areas as $area) {
                $listing->printAreas()->create([
                    'catalog_print_area_id' => $area['print_area_id'],
                    'catalog_technique_id' => $area['technique_id'],
                    'placement_preset' => $area['placement_preset'],
                ]);
            }

            foreach ($product->variants()->where('is_active', true)->get() as $variant) {
                $listing->variants()->create(['catalog_variant_id' => $variant->id]);
            }

            return $listing;
        });
    }

    /**
     * @param  array<int, array{print_area_id: int, technique_id: int, placement_preset: string}>  $areas
     */
    protected function validateAreas(CatalogProduct $product, array $areas): void
    {
        if ($areas === [] || count($areas) > self::MAX_PRINT_AREAS) {
            throw ValidationException::withMessages(['areas' => 'Choose between 1 and '.self::MAX_PRINT_AREAS.' print areas.']);
        }

        if (count(array_unique(array_column($areas, 'print_area_id'))) !== count($areas)) {
            throw ValidationException::withMessages(['areas' => 'Each print area can be used only once.']);
        }

        foreach ($areas as $area) {
            $printArea = CatalogPrintArea::where('catalog_product_id', $product->id)->find($area['print_area_id']);
            $technique = $printArea
                ? CatalogTechnique::where('catalog_print_area_id', $printArea->id)->where('is_active', true)->find($area['technique_id'])
                : null;

            if (! $printArea || ! $technique || ! $technique->offersPlacementPreset($area['placement_preset'])) {
                throw ValidationException::withMessages(['areas' => 'Choose a print area, technique and placement offered by this product.']);
            }
        }
    }

    protected function validateProfitRange(?float $min, ?float $max): void
    {
        if ($min === null && $max === null) {
            return;
        }

        $settings = PricingSetting::current();
        $floor = (float) $settings->artist_profit_floor;
        $ceiling = (float) $settings->artist_profit_ceiling;

        if ($min === null || $max === null || $min < $floor || $max > $ceiling || $max < $min) {
            throw ValidationException::withMessages([
                'profit' => "Profit must be between {$floor} and {$ceiling} EGP, with the maximum at least the minimum.",
            ]);
        }
    }
}
