<?php

namespace App\Services\Referrals;

use App\Enums\OrderStatus;
use App\Models\User;
use App\Services\Pricing\PricingCalculator;

/**
 * Referral tier perks: an artist whose delivered referred orders in the rolling window reach a tier keeps
 * part of the platform percentage cut on their own sales. The tier is computed when an order is placed, so
 * nothing is stored; the retail price is unchanged and only the split between platform and artist moves.
 */
class ReferralTiers
{
    /** @var array<int, float> */
    private array $waiveCache = [];

    public function deliveredReferredOrders(User $artist): int
    {
        $windowDays = (int) config('shop.referrals.tier_window_days', 90);

        return $artist->referredOrders()
            ->whereIn('status', [OrderStatus::DELIVERED, OrderStatus::COMPLETED])
            ->where('delivered_at', '>=', now()->subDays($windowDays))
            ->count();
    }

    /**
     * Share (0–1) of the platform percentage cut moved to this artist's profit on their sales.
     */
    public function waiveFor(User $artist): float
    {
        return $this->waiveCache[$artist->id] ??= (float) ($this->tierFor($this->deliveredReferredOrders($artist))['waive'] ?? 0.0);
    }

    /**
     * @return array{count: int, current: ?array{delivered_orders: int, waive: float}, next: ?array{delivered_orders: int, waive: float}}
     */
    public function progress(User $artist): array
    {
        $count = $this->deliveredReferredOrders($artist);

        return [
            'count' => $count,
            'current' => $this->tierFor($count),
            'next' => collect($this->tiers())->first(fn (array $tier) => $tier['delivered_orders'] > $count),
        ];
    }

    /**
     * The amount moved from the platform cut to the artist: `waive` of the percentage cut, computed in
     * piastres on the same base as {@see PricingCalculator} (print cost + artist
     * profit). The fixed fee and the rounding bonus stay with the platform.
     */
    public function bonusFor(float $printCost, float $artistProfit, float $platformPercent, float $waive): float
    {
        if ($waive <= 0.0) {
            return 0.0;
        }

        $subtotalPiastres = (int) round($printCost * 100) + (int) round($artistProfit * 100);
        $percentageCutPiastres = (int) round($subtotalPiastres * $platformPercent);

        return (int) round($percentageCutPiastres * min(1.0, $waive)) / 100;
    }

    /**
     * @return ?array{delivered_orders: int, waive: float}
     */
    private function tierFor(int $deliveredOrders): ?array
    {
        return collect($this->tiers())
            ->filter(fn (array $tier) => $deliveredOrders >= $tier['delivered_orders'])
            ->last();
    }

    /**
     * Configured tiers, sorted by threshold.
     *
     * @return array<int, array{delivered_orders: int, waive: float}>
     */
    private function tiers(): array
    {
        return collect((array) config('shop.referrals.tiers', []))
            ->map(fn (array $tier) => ['delivered_orders' => (int) $tier['delivered_orders'], 'waive' => (float) $tier['waive']])
            ->sortBy('delivered_orders')
            ->values()
            ->all();
    }
}
