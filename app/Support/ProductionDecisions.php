<?php

namespace App\Support;

use App\Models\CatalogTechnique;
use App\Models\CatalogVariant;
use App\Models\Design;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The single source of truth for admin inputs that decide money or fulfillment in production.
 * Each input carries a red mark; a page's sidebar link carries one until all of its inputs are
 * recorded. Built-in defaults count as recorded.
 */
class ProductionDecisions
{
    /**
     * Back-office routes whose pages hold marked inputs.
     *
     * @var list<string>
     */
    public const ROUTES = [
        'pricing-limits.index',
        'fulfillment-settings.index',
        'catalog.index',
    ];

    /**
     * Routes whose marked inputs are not all recorded yet.
     *
     * @return list<string>
     */
    public static function pendingRoutes(): array
    {
        return array_values(array_filter(self::ROUTES, fn (string $route) => ! self::isRecorded($route)));
    }

    public static function isRecorded(string $route): bool
    {
        return match ($route) {
            // Their columns are never empty and defaults count as recorded, so only the inputs are marked.
            'pricing-limits.index', 'fulfillment-settings.index' => true,
            'catalog.index' => self::catalogProductsMissingCosts()->isEmpty(),
            default => true,
        };
    }

    /**
     * Products a design is listed on that still lack a base cost or a printing price.
     *
     * @return Collection<int, int> number of missing costs, keyed by catalog product id
     */
    public static function catalogProductsMissingCosts(): Collection
    {
        $used = Listing::query()->whereIn('design_id', Design::query()->select('id'))->select('catalog_product_id');

        $sizes = CatalogVariant::query()
            ->whereIn('catalog_product_id', $used)
            ->where('is_active', true)
            ->whereNull('print_cost')
            ->selectRaw('catalog_product_id, count(*) as missing')
            ->groupBy('catalog_product_id')
            ->pluck('missing', 'catalog_product_id');

        $printing = CatalogTechnique::query()
            ->join('catalog_print_areas', 'catalog_print_areas.id', '=', 'catalog_techniques.catalog_print_area_id')
            ->whereIn('catalog_print_areas.catalog_product_id', $used)
            ->where('catalog_techniques.is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('catalog_techniques.printlet_price')->orWhere('catalog_techniques.printlet_price', '<=', 0))
            ->whereNull('catalog_techniques.manual_price')
            ->selectRaw('catalog_print_areas.catalog_product_id as product_id, count(*) as missing')
            ->groupBy('catalog_print_areas.catalog_product_id')
            ->pluck('missing', 'product_id');

        $totals = [];
        foreach ([$sizes, $printing] as $counts) {
            foreach ($counts as $productId => $count) {
                $totals[(int) $productId] = ($totals[(int) $productId] ?? 0) + (int) $count;
            }
        }

        return collect($totals);
    }
}
