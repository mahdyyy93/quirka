<?php

namespace App\Livewire\Artist\Designs;

use App\Enums\DesignStatus;
use App\Models\CatalogProduct;
use App\Models\Design;
use App\Models\Listing;
use App\Services\Designs\DesignService;
use App\Services\Listings\ListingPreviews;
use App\Services\Listings\ListingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

    public string $title = '';

    public string $description = '';

    #[Locked]
    public ?int $editingListingId = null;

    /** @var array<int, array{enabled: bool, technique_id: ?int, placement_preset: ?string}> */
    public array $editAreas = [];

    /** @var array<int, int|string> */
    public array $editVariants = [];

    public ?float $editMinProfit = null;

    public ?float $editMaxProfit = null;

    public function mount(Design $design): void
    {
        $this->designId = $design->id;
        $design = $this->authorizeDesign('designs.view');

        $this->title = $design->title;
        $this->description = (string) $design->description;
    }

    public function updatedCatalogProductId(): void
    {
        $product = $this->catalogProductId ? CatalogProduct::offerable()->with('printAreas.techniques')->find($this->catalogProductId) : null;

        $this->areas = $product ? $this->areaDefaults($product) : [];
    }

    public function addListing(ListingService $listings): void
    {
        $design = $this->authorizeProductChange();
        $this->validate(['catalogProductId' => ['required', 'integer']]);

        $product = CatalogProduct::offerable()->findOrFail($this->catalogProductId);

        $listings->create($design, $product, $this->chosenAreas($this->areas), $this->minProfit, $this->maxProfit);

        $this->reset(['catalogProductId', 'areas', 'minProfit', 'maxProfit']);
        session()->flash('message', 'Product added. Prices appear once costs are confirmed.');
    }

    public function editListing(int $listingId): void
    {
        $design = $this->authorizeProductChange();
        $listing = $this->listingOf($design, $listingId);

        $this->resetValidation();
        $this->editingListingId = $listing->id;
        $this->editAreas = $this->areaDefaults($listing->catalogProduct);

        foreach ($listing->printAreas as $area) {
            $this->editAreas[$area->catalog_print_area_id] = [
                'enabled' => true,
                'technique_id' => $area->catalog_technique_id,
                'placement_preset' => $area->placement_preset,
            ];
        }

        $this->editVariants = $listing->variants->where('is_active', true)->pluck('catalog_variant_id')->all();
        $this->editMinProfit = $listing->artist_min_profit === null ? null : (float) $listing->artist_min_profit;
        $this->editMaxProfit = $listing->artist_max_profit === null ? null : (float) $listing->artist_max_profit;
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingListingId', 'editAreas', 'editVariants', 'editMinProfit', 'editMaxProfit']);
        $this->resetValidation();
    }

    public function saveListing(ListingService $listings): void
    {
        $design = $this->authorizeProductChange();
        $listing = $this->listingOf($design, (int) $this->editingListingId);

        DB::transaction(function () use ($listings, $listing) {
            $listings->updateProduct($listing, $this->chosenAreas($this->editAreas));
            $listings->setVariants($listing, array_map(intval(...), $this->editVariants));
            $listings->setProfit($listing, $this->editMinProfit, $this->editMaxProfit);
        });

        $this->cancelEdit();
        session()->flash('message', 'Product updated.');
    }

    public function removeListing(int $listingId): void
    {
        $design = $this->authorizeProductChange();

        $this->listingOf($design, $listingId)->delete();
        $this->cancelEdit();
    }

    public function refreshPreviews(int $listingId, ListingPreviews $previews): void
    {
        $design = $this->authorizeDesign('designs.edit');

        $previews->request($this->listingOf($design, $listingId), retry: true);
    }

    public function saveDetails(DesignService $designs): void
    {
        $design = $this->authorizeDesign('designs.edit');
        $this->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $designs->updateDetails($design, ['title' => $this->title, 'description' => $this->description ?: null]);
        session()->flash('message', 'Details saved.');
    }

    public function deactivate(DesignService $designs): void
    {
        $designs->deactivate($this->authorizeOwnDesign());
        session()->flash('message', 'Design deactivated. It is no longer on sale.');
    }

    public function reactivate(DesignService $designs): void
    {
        $designs->reactivate($this->authorizeOwnDesign());
        session()->flash('message', 'Design reactivated.');
    }

    public function deleteDesign(DesignService $designs): void
    {
        $designs->delete($this->authorizeDesign('designs.delete'));

        session()->flash('message', 'Design deleted.');
        $this->redirectRoute('designs.index');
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

    /**
     * Every print area of a product, switched off, with its first technique and placement.
     *
     * @return array<int, array{enabled: bool, technique_id: ?int, placement_preset: ?string}>
     */
    protected function areaDefaults(CatalogProduct $product): array
    {
        $areas = [];
        foreach ($product->printAreas as $area) {
            $technique = $area->techniques->firstWhere('is_active', true);
            $areas[$area->id] = [
                'enabled' => false,
                'technique_id' => $technique?->id,
                'placement_preset' => $technique?->placement_presets[0] ?? null,
            ];
        }

        return $areas;
    }

    /**
     * @param  array<int, array{enabled: bool, technique_id: ?int, placement_preset: ?string}>  $areas
     * @return array<int, array{print_area_id: int, technique_id: int, placement_preset: string}>
     */
    protected function chosenAreas(array $areas): array
    {
        $chosen = [];
        foreach ($areas as $areaId => $area) {
            if (! empty($area['enabled'])) {
                $chosen[] = [
                    'print_area_id' => (int) $areaId,
                    'technique_id' => (int) ($area['technique_id'] ?? 0),
                    'placement_preset' => (string) ($area['placement_preset'] ?? ''),
                ];
            }
        }

        return $chosen;
    }

    protected function listingOf(Design $design, int $listingId): Listing
    {
        return Listing::where('design_id', $design->id)->findOrFail($listingId);
    }

    /**
     * Products are frozen while a design is being reviewed.
     */
    protected function authorizeProductChange(): Design
    {
        $design = $this->authorizeDesign('designs.edit');

        abort_if($design->status === DesignStatus::SUBMITTED, 403);

        return $design;
    }

    /**
     * Only the artist deactivates, so "deactivated by artist" is always true.
     */
    protected function authorizeOwnDesign(): Design
    {
        $design = $this->authorizeDesign('designs.edit');

        abort_unless($design->user_id === Auth::id(), 403);

        return $design;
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

        $products = CatalogProduct::offerable()
            ->with('printAreas.techniques')
            ->whereNotIn('id', $design->listings->pluck('catalog_product_id'))
            ->orderBy('name')
            ->get();

        $previews = app(ListingPreviews::class);
        $mockups = $design->listings->mapWithKeys(fn (Listing $listing) => [$listing->id => $previews->summary($listing)])->all();

        return view('livewire.artist.designs.manage', [
            'mockups' => $mockups,
            'mockupsPending' => collect($mockups)->flatten(1)->contains('pending', true),
            'design' => $design,
            'products' => $products,
            'editable' => $design->status !== DesignStatus::SUBMITTED,
            'submittable' => in_array($design->status, [DesignStatus::DRAFT, DesignStatus::REJECTED], true),
            'isOwner' => $design->user_id === Auth::id(),
            'editingListing' => $design->listings->firstWhere('id', $this->editingListingId)
                ?->load('catalogProduct.printAreas.techniques', 'catalogProduct.variants'),
            'selectedProduct' => $products->firstWhere('id', $this->catalogProductId),
        ]);
    }
}
