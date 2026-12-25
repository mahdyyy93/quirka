<?php

namespace App\Services\Listings;

use App\Models\CatalogPrintArea;
use App\Models\CatalogProduct;
use App\Models\CatalogTechnique;
use App\Models\Design;
use App\Models\Listing;
use App\Models\ListingPreview;
use App\Models\PricingSetting;
use App\Services\Pricing\CatalogCosts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ListingService
{
    public const MAX_PRINT_AREAS = 10;

    public function __construct(
        private readonly ListingPreviews $previews,
        private readonly CatalogCosts $costs,
    ) {}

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
        if (! $product->isOfferable()) {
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

            $this->costs->applyToListing($listing);
            $this->previews->request($listing);

            return $listing;
        });
    }

    /**
     * Change where and how the design is printed on a product.
     *
     * Another print area or technique changes what printing costs, so costs and prices are cleared
     * until an admin enters them again. Any change makes the mockups stale.
     *
     * @param  array<int, array{print_area_id: int, technique_id: int, placement_preset: string}>  $areas
     */
    public function updateProduct(Listing $listing, array $areas): void
    {
        $this->validateAreas($listing->catalogProduct, $areas);

        $current = $listing->printAreas()->get()->map(fn ($area) => [
            'print_area_id' => $area->catalog_print_area_id,
            'technique_id' => $area->catalog_technique_id,
            'placement_preset' => $area->placement_preset,
        ]);
        $chosen = collect($areas);

        $printing = fn ($set) => $set->map(fn ($a) => $a['print_area_id'].':'.$a['technique_id'])->sort()->values()->all();
        $layout = fn ($set) => $set->map(fn ($a) => $a['print_area_id'].':'.$a['technique_id'].':'.$a['placement_preset'])->sort()->values()->all();

        if ($layout($current) === $layout($chosen)) {
            return;
        }

        $costChanged = $printing($current) !== $printing($chosen);

        DB::transaction(function () use ($listing, $areas, $costChanged) {
            $listing->printAreas()->delete();

            foreach ($areas as $area) {
                $listing->printAreas()->create([
                    'catalog_print_area_id' => $area['print_area_id'],
                    'catalog_technique_id' => $area['technique_id'],
                    'placement_preset' => $area['placement_preset'],
                ]);
            }

            if ($costChanged) {
                $listing->variants()->update([
                    'print_cost' => null,
                    'price' => null,
                    'artist_profit' => null,
                    'platform_cut' => null,
                    'platform_fixed_fee' => null,
                    'cost_quoted_at' => null,
                ]);
            }

            $this->costs->applyToListing($listing);
            $this->discardPreviews($listing);
        });
    }

    /**
     * Choose which of the product's sizes and colours are sold.
     *
     * @param  array<int, int>  $catalogVariantIds
     */
    public function setVariants(Listing $listing, array $catalogVariantIds): void
    {
        $offered = $listing->catalogProduct->variants()->where('is_active', true)->pluck('id');
        $chosen = $offered->intersect($catalogVariantIds);

        if ($chosen->isEmpty()) {
            throw ValidationException::withMessages(['variants' => 'Keep at least one size or colour on sale.']);
        }

        DB::transaction(function () use ($listing, $offered, $chosen) {
            foreach ($offered as $catalogVariantId) {
                $on = $chosen->contains($catalogVariantId);
                $variant = $listing->variants()->where('catalog_variant_id', $catalogVariantId)->first();

                if ($variant) {
                    $variant->update(['is_active' => $on]);
                } elseif ($on) {
                    $listing->variants()->create(['catalog_variant_id' => $catalogVariantId]);
                }
            }

            $this->costs->applyToListing($listing);
            $this->previews->request($listing);
        });
    }

    /**
     * Set this product's earnings range, or clear it to follow the artist's default.
     * ListingPricingObserver reprices the listing.
     */
    public function setProfit(Listing $listing, ?float $minProfit, ?float $maxProfit): void
    {
        $this->validateProfitRange($minProfit, $maxProfit);

        $listing->update(['artist_min_profit' => $minProfit, 'artist_max_profit' => $maxProfit]);
    }

    protected function discardPreviews(Listing $listing): void
    {
        $previews = ListingPreview::whereIn('listing_variant_id', $listing->variants()->select('id'))->get();
        $paths = $previews->flatMap(fn (ListingPreview $preview) => $preview->mockup_paths ?? [])->all();

        $previews->each->delete();

        DB::afterCommit(fn () => Storage::disk(ListingPreview::disk())->delete($paths));

        $this->previews->request($listing);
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
