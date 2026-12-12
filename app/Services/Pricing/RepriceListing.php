<?php

namespace App\Services\Pricing;

use App\Models\Listing;
use App\Models\PricingSetting;

class RepriceListing
{
    public function __construct(
        protected PricingCalculator $calculator
    ) {}

    /**
     * Recalculate the prices of every costed variant of a listing.
     *
     * @return int Number of variants updated
     */
    public function reprice(Listing $listing): int
    {
        $variants = $listing->variants()->whereNotNull('print_cost')->get();
        if ($variants->isEmpty()) {
            return 0;
        }

        [$artistMinProfit, $artistMaxProfit] = $listing->effectiveArtistProfitRange();
        $settings = PricingSetting::current();

        $costs = [];
        foreach ($variants as $variant) {
            $costs[$variant->id] = (float) $variant->print_cost;
        }

        $breakdowns = $this->calculator->calculate(
            costsByVariantId: $costs,
            artistMinProfit: $artistMinProfit,
            artistMaxProfit: $artistMaxProfit,
            platformPercent: (float) $settings->platform_percent,
            platformFixedFeePerItem: (float) $settings->platform_fixed_fee_per_item,
            roundingStep: (float) $settings->rounding_step
        );

        $updated = 0;
        foreach ($variants as $variant) {
            $breakdown = $breakdowns[$variant->id] ?? null;
            if ($breakdown === null) {
                continue;
            }

            $variant->update([
                'price' => $breakdown->unitPrice,
                'artist_profit' => $breakdown->artistProfit,
                'platform_cut' => $breakdown->platformCut,
                'platform_fixed_fee' => $breakdown->platformFixedFee,
            ]);
            $updated++;
        }

        return $updated;
    }
}
