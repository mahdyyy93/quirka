<?php

namespace App\Livewire\Artist\Designs;

use App\Enums\DesignStatus;
use App\Models\CatalogProduct;
use App\Models\Design;
use App\Models\Listing;
use App\Services\Designs\DesignService;
use App\Services\Listings\ListingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.back-office')]
class Manage extends Component
{
    #[Locked]
    public int $designId;

    public ?int $catalogProductId = null;

    /** @var array<int, array{enabled: bool, technique_id: ?int, placement_preset: ?string}> */
    public array $areas = [];

    public ?float $minProfit = null;

    public ?float $maxProfit = null;

    public function mount(Design $design): void
    {
        $this->designId = $design->id;
        $this->authorizeDesign('designs.view');
    }

    public function updatedCatalogProductId(): void
    {
        $this->areas = [];
        $product = $this->catalogProductId ? CatalogProduct::sellable()->with('printAreas.techniques')->find($this->catalogProductId) : null;

        foreach ($product ? $product->printAreas : [] as $area) {
            $technique = $area->techniques->firstWhere('is_active', true);
            $this->areas[$area->id] = [
                'enabled' => false,
                'technique_id' => $technique?->id,
                'placement_preset' => $technique?->placement_presets[0] ?? null,
            ];
        }
    }

    public function addListing(ListingService $listings): void
    {
        $design = $this->authorizeDesign('designs.edit');
        $this->validate(['catalogProductId' => ['required', 'integer']]);

        $product = CatalogProduct::sellable()->findOrFail($this->catalogProductId);

        $chosen = [];
        foreach ($this->areas as $areaId => $area) {
            if (! empty($area['enabled'])) {
                $chosen[] = [
                    'print_area_id' => (int) $areaId,
                    'technique_id' => (int) ($area['technique_id'] ?? 0),
                    'placement_preset' => (string) ($area['placement_preset'] ?? ''),
                ];
            }
        }

        $listings->create($design, $product, $chosen, $this->minProfit, $this->maxProfit);

        $this->reset(['catalogProductId', 'areas', 'minProfit', 'maxProfit']);
        session()->flash('message', 'Product added. Prices appear once costs are confirmed.');
    }

    public function removeListing(int $listingId): void
    {
        $design = $this->authorizeDesign('designs.edit');

        Listing::where('design_id', $design->id)->findOrFail($listingId)->delete();
    }

    public function submitForReview(DesignService $designs): void
    {
        $design = $this->authorizeDesign('designs.edit');

        if ($design->listings()->doesntExist()) {
            $this->addError('submit', 'Add at least one product before submitting.');

            return;
        }

        $designs->submit($design, Auth::user());
        session()->flash('message', 'Submitted for review.');
    }

    protected function authorizeDesign(string $permission): Design
    {
        $user = Auth::user();
        $design = Design::findOrFail($this->designId);

        abort_unless(
            $user?->can($permission) && ($user->can('designs.view-all') || $design->user_id === $user->id),
            403
        );

        return $design;
    }

    public function render(): View
    {
        $design = $this->authorizeDesign('designs.view')->load(['listings.catalogProduct', 'listings.variants.catalogVariant', 'listings.printAreas', 'histories']);

        $products = CatalogProduct::sellable()
            ->with('printAreas.techniques')
            ->whereNotIn('id', $design->listings->pluck('catalog_product_id'))
            ->orderBy('name')
            ->get();

        return view('livewire.artist.designs.manage', [
            'design' => $design,
            'products' => $products,
            'editable' => in_array($design->status, [DesignStatus::DRAFT, DesignStatus::REJECTED], true),
            'selectedProduct' => $products->firstWhere('id', $this->catalogProductId),
        ]);
    }
}
