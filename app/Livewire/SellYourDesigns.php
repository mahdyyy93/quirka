<?php

namespace App\Livewire;

use App\Models\CatalogProduct;
use App\Models\Design;
use App\Models\PricingSetting;
use App\Services\Artists\FoundingArtists;
use App\Services\Pricing\PriceBreakdown;
use App\Services\Pricing\PricingCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Public "sell your designs" landing page with an earnings calculator for prospective artists.
 */
#[Layout('layouts.app')]
class SellYourDesigns extends Component
{
    public const DEFAULT_PROFIT = 50.0;

    public const DEFAULT_SALES_PER_MONTH = 10;

    public const MIN_SALES_PER_MONTH = 1;

    public const MAX_SALES_PER_MONTH = 500;

    public ?int $productId = null;

    public ?float $profit = null;

    public ?int $salesPerMonth = self::DEFAULT_SALES_PER_MONTH;

    public function mount(): void
    {
        $this->productId = $this->products()->first()?->id;
        $this->profit = $this->clampProfit(self::DEFAULT_PROFIT);
    }

    public function updatedProductId(): void
    {
        if (! $this->products()->contains('id', $this->productId)) {
            $this->productId = $this->products()->first()?->id;
        }
    }

    public function updatedProfit(): void
    {
        $this->profit = $this->clampProfit($this->profit);
    }

    public function updatedSalesPerMonth(): void
    {
        $this->salesPerMonth = max(self::MIN_SALES_PER_MONTH, min(self::MAX_SALES_PER_MONTH, (int) $this->salesPerMonth));
    }

    /**
     * Sellable catalog products that have a known print cost, with their lowest variant cost as `from_cost`.
     *
     * @return Collection<int, CatalogProduct>
     */
    #[Computed]
    public function products(): Collection
    {
        return CatalogProduct::sellable()
            ->whereHas('variants', fn ($query) => $query->whereNotNull('print_cost'))
            ->withMin('variants as from_cost', 'print_cost')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function settings(): PricingSetting
    {
        return PricingSetting::current();
    }

    #[Computed]
    public function breakdown(): ?PriceBreakdown
    {
        $product = $this->products()->firstWhere('id', $this->productId);

        if ($product === null) {
            return null;
        }

        $profit = $this->clampProfit($this->profit);
        $settings = $this->settings();

        $breakdowns = app(PricingCalculator::class)->calculate(
            [(float) $product->getAttribute('from_cost')],
            $profit,
            $profit,
            (float) $settings->platform_percent,
            (float) $settings->platform_fixed_fee_per_item,
            (float) $settings->rounding_step,
        );

        return $breakdowns[0];
    }

    #[Computed]
    public function monthlyEarnings(): float
    {
        $breakdown = $this->breakdown();

        return $breakdown === null ? 0.0 : $breakdown->artistProfit * (int) $this->salesPerMonth;
    }

    /**
     * The largest share of Quirka's cut (as a whole percent) an artist keeps on referred sales.
     */
    #[Computed]
    public function maxReferralWaivePercent(): int
    {
        /** @var array<int, array{delivered_orders: int, waive: float}> $tiers */
        $tiers = config('shop.referrals.tiers', []);

        return (int) round(((float) collect($tiers)->max('waive')) * 100);
    }

    public function render(): View
    {
        return view('livewire.sell-your-designs', [
            'isArtist' => Auth::user()?->isArtist() ?? false,
            'showcase' => Design::onSale()->with('user.artistProfile')->orderByDesc('is_featured')->latest()->take(3)->get(),
            'foundingSpotsOpen' => app(FoundingArtists::class)->hasOpenSpots(),
        ]);
    }

    protected function clampProfit(?float $profit): float
    {
        $settings = $this->settings();
        $floor = (float) $settings->artist_profit_floor;
        $ceiling = (float) $settings->artist_profit_ceiling;

        return max($floor, min($ceiling, $profit ?? $floor));
    }
}
