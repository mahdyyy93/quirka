<?php

namespace App\Livewire\Admin;

use App\Models\ListingVariant;
use App\Services\Pricing\RepriceListing;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Manual print costs per listing variant. Phase B replaces this with probe quotes from Printlet.
 */
#[Layout('layouts.back-office')]
class ListingCosts extends Component
{
    /** @var array<int, string|float|null> */
    public array $costs = [];

    public function mount(): void
    {
        abort_unless(Auth::user()?->can('catalog.manage'), 403);

        foreach ($this->variants() as $variant) {
            $this->costs[$variant->id] = $variant->print_cost;
        }
    }

    public function save(int $variantId, RepriceListing $repricer): void
    {
        abort_unless(Auth::user()?->can('catalog.manage'), 403);

        $this->validate(["costs.{$variantId}" => ['required', 'numeric', 'min:0.01', 'max:100000']]);

        $variant = ListingVariant::findOrFail($variantId);
        $variant->update([
            'print_cost' => $this->costs[$variantId],
            'cost_source' => ListingVariant::COST_SOURCE_MANUAL,
            'cost_quoted_at' => now(),
        ]);

        $repricer->reprice($variant->listing);

        session()->flash('message', 'Cost saved and listing repriced.');
    }

    /**
     * @return Collection<int, ListingVariant>
     */
    protected function variants()
    {
        return ListingVariant::with(['listing.design', 'listing.catalogProduct', 'catalogVariant'])
            ->where('is_active', true)
            ->whereHas('listing.design', fn ($query) => $query->whereNull('deleted_at'))
            ->orderByRaw('print_cost IS NOT NULL')
            ->orderBy('id')
            ->get();
    }

    public function render(): View
    {
        abort_unless(Auth::user()?->can('catalog.manage'), 403);

        return view('livewire.admin.listing-costs', ['variants' => $this->variants()]);
    }
}
