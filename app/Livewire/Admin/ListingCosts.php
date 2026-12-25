<?php

namespace App\Livewire\Admin;

use App\Models\ListingVariant;
use App\Services\Pricing\CatalogCosts;
use App\Services\Pricing\RepriceListing;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Cost exceptions: designs whose print cost is set by hand instead of from the catalog
 * (base cost of the size plus printing prices). Find any design to override it, or hand it back
 * to the catalog cost.
 */
#[Layout('layouts.back-office')]
class ListingCosts extends Component
{
    public string $search = '';

    /** @var array<int, string|float|null> */
    public array $costs = [];

    public function mount(): void
    {
        $this->authorizeManage();
    }

    public function save(int $variantId, RepriceListing $repricer): void
    {
        $this->authorizeManage();

        $this->validate(["costs.{$variantId}" => ['required', 'numeric', 'min:0.01', 'max:100000']]);

        $variant = $this->visibleVariants()->findOrFail($variantId);
        $variant->update([
            'print_cost' => $this->costs[$variantId],
            'cost_source' => ListingVariant::COST_SOURCE_MANUAL,
            'cost_quoted_at' => now(),
        ]);

        $repricer->reprice($variant->listing);

        session()->flash('message', 'Cost saved and design repriced.');
    }

    /**
     * Drop the override; the catalog cost applies again (the size stops selling if it has none).
     */
    public function useCatalogCost(int $variantId, CatalogCosts $catalogCosts): void
    {
        $this->authorizeManage();

        $variant = $this->visibleVariants()->findOrFail($variantId);
        $variant->update([
            'print_cost' => null,
            'price' => null,
            'artist_profit' => null,
            'platform_cut' => null,
            'platform_fixed_fee' => null,
            'cost_source' => ListingVariant::COST_SOURCE_CATALOG,
            'cost_quoted_at' => null,
        ]);

        $catalogCosts->applyToListing($variant->listing);
        unset($this->costs[$variantId]);

        session()->flash('message', 'Override removed; the catalog cost applies.');
    }

    /**
     * @return Builder<ListingVariant>
     */
    protected function visibleVariants(): Builder
    {
        return ListingVariant::query()
            ->with(['listing.design', 'listing.catalogProduct', 'listing.printAreas.technique', 'catalogVariant'])
            ->where('is_active', true)
            ->whereHas('listing.design', fn ($query) => $query->whereNull('deleted_at'));
    }

    /**
     * @return Collection<int, ListingVariant>
     */
    protected function overrides(): Collection
    {
        return $this->visibleVariants()->where('cost_source', ListingVariant::COST_SOURCE_MANUAL)->orderBy('id')->get();
    }

    /**
     * @return Collection<int, ListingVariant>
     */
    protected function searchResults(): Collection
    {
        $term = trim($this->search);

        if ($term === '') {
            return new Collection;
        }

        return $this->visibleVariants()
            ->where('cost_source', '!=', ListingVariant::COST_SOURCE_MANUAL)
            ->whereHas('listing', fn ($listing) => $listing
                ->whereHas('design', fn ($design) => $design->where('title', 'like', "%{$term}%"))
                ->orWhereHas('catalogProduct', fn ($product) => $product->where('name', 'like', "%{$term}%")))
            ->orderBy('id')
            ->limit(30)
            ->get();
    }

    protected function authorizeManage(): void
    {
        abort_unless(Auth::user()?->can('catalog.manage'), 403);
    }

    public function render(CatalogCosts $catalogCosts): View
    {
        $this->authorizeManage();

        $overrides = $this->overrides();
        $results = $this->searchResults();

        foreach ($overrides->concat($results) as $variant) {
            $this->costs[$variant->id] ??= $variant->print_cost;
        }

        return view('livewire.admin.listing-costs', [
            'overrides' => $overrides,
            'results' => $results,
            'catalogCosts' => $catalogCosts,
        ]);
    }
}
