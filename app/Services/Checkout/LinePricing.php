<?php

namespace App\Services\Checkout;

use App\Models\PricingSetting;
use App\Services\Pricing\PricingCalculator;

/**
 * The price breakdown frozen onto an order line: print cost, artist profit, platform cut and fixed fee per
 * unit. Checkout uses the same numbers to cap discounts, so a preview and the placed order always agree.
 */
class LinePricing
{
    public function __construct(private readonly PricingCalculator $calculator) {}

    /**
     * @param  array<string, mixed>  $item  a hydrated line (see CartHydrator::hydrate)
     * @return array{print_cost: float, artist_profit: float, platform_cut: float, platform_fixed_fee: float}
     */
    public function breakdown(array $item, ?PricingSetting $settings = null): array
    {
        $settings ??= PricingSetting::current();
        $variant = $item['variant'];
        $listing = $item['listing'];

        [$artistMinProfit, $artistMaxProfit] = $listing->effectiveArtistProfitRange();

        // Interpolate across every costed sibling variant, matching RepriceListing.
        $costs = $listing->variants()
            ->whereNotNull('print_cost')
            ->pluck('print_cost', 'id')
            ->map(fn ($cost) => (float) $cost)
            ->all();

        $breakdown = $this->calculator->calculate(
            costsByVariantId: $costs,
            artistMinProfit: $artistMinProfit,
            artistMaxProfit: $artistMaxProfit,
            platformPercent: (float) $settings->platform_percent,
            platformFixedFeePerItem: (float) $settings->platform_fixed_fee_per_item,
            roundingStep: (float) $settings->rounding_step
        )[$variant->id] ?? null;

        return [
            'print_cost' => $breakdown ? $breakdown->printCost : (float) $variant->print_cost,
            'artist_profit' => $breakdown ? $breakdown->artistProfit : 0.00,
            'platform_cut' => $breakdown ? $breakdown->platformCut : 0.00,
            'platform_fixed_fee' => $breakdown ? $breakdown->platformFixedFee : (float) $settings->platform_fixed_fee_per_item,
        ];
    }
}
