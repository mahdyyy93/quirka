<?php

namespace App\Livewire\Admin;

use App\Enums\DesignStatus;
use App\Models\CatalogPrintArea;
use App\Models\CatalogProduct;
use App\Models\CatalogTechnique;
use App\Models\CatalogVariant;
use App\Services\Pricing\CatalogCosts;
use App\Support\ProductionDecisions;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Admin view of the catalog mirror (filled by `printlet:sync-catalog`): which products sell and what
 * each size costs to print. Rows can also be added by hand with Printlet's opaque ids.
 */
#[Layout('layouts.back-office')]
class CatalogManager extends Component
{
    #[Locked]
    public ?int $productId = null;

    public string $printletId = '';

    public string $name = '';

    public bool $requiresPhoneModel = false;

    public string $phoneModels = '';

    public string $variantPrintletId = '';

    public string $variantLabel = '';

    public string $areaPrintletId = '';

    public string $areaKey = '';

    public string $areaName = '';

    public ?int $techniqueAreaId = null;

    public string $techniquePrintletId = '';

    public string $techniqueName = '';

    /** @var array<int, string> */
    public array $presets = ['center'];

    public string $search = '';

    /** @var 'all'|'enabled'|'disabled' */
    public string $status = 'all';

    /** @var array<int, string|float|null> */
    public array $costs = [];

    /** @var array<int, string|float|null> Printing prices typed for techniques Printlet gives none for. */
    public array $printPrices = [];

    public function createProduct(): void
    {
        $this->authorizeManage();

        $this->validate([
            'printletId' => ['required', 'string', 'max:100', 'unique:catalog_products,printlet_id'],
            'name' => ['required', 'string', 'max:150'],
        ]);

        $models = array_values(array_filter(array_map('trim', explode(',', $this->phoneModels))));

        $product = CatalogProduct::create([
            'printlet_id' => $this->printletId,
            'name' => $this->name,
            'requires_phone_model' => $this->requiresPhoneModel,
            'phone_models' => $this->requiresPhoneModel ? $models : null,
            'is_enabled' => false,
        ]);

        $this->reset(['printletId', 'name', 'requiresPhoneModel', 'phoneModels']);
        $this->productId = $product->id;
        $this->costs = [];
        $this->dispatch('product-selected');
    }

    public function selectProduct(int $id): void
    {
        $this->authorizeView();
        $product = CatalogProduct::findOrFail($id);
        $this->productId = $product->id;
        $this->costs = $product->variants()->pluck('print_cost', 'id')->all();
        $this->printPrices = CatalogTechnique::whereIn('catalog_print_area_id', $product->printAreas()->select('id'))
            ->pluck('manual_price', 'id')
            ->all();
        $this->resetValidation();
        $this->dispatch('product-selected');
    }

    public function saveCost(int $variantId, CatalogCosts $catalogCosts): void
    {
        $this->authorizeManage();

        $variant = CatalogVariant::where('catalog_product_id', $this->productId)->findOrFail($variantId);
        $this->validate(["costs.{$variantId}" => ['required', 'numeric', 'min:0', 'max:100000']]);

        $variant->update(['print_cost' => $this->costs[$variantId]]);
        $catalogCosts->applyToVariant($variant);

        session()->flash('message', 'Base cost saved.');
    }

    public function savePrintPrice(int $techniqueId, CatalogCosts $catalogCosts): void
    {
        $this->authorizeManage();

        $technique = CatalogTechnique::whereIn('catalog_print_area_id', CatalogPrintArea::where('catalog_product_id', $this->productId)->select('id'))
            ->findOrFail($techniqueId);
        abort_if($technique->hasPrintletPrice(), 403);

        // 0 is allowed: printing is included in the base cost.
        $this->validate(["printPrices.{$techniqueId}" => ['required', 'numeric', 'min:0', 'max:100000']]);

        $technique->update(['manual_price' => $this->printPrices[$techniqueId]]);
        $catalogCosts->applyToTechnique($technique);

        session()->flash('message', 'Printing price saved.');
    }

    public function toggleEnabled(int $id): void
    {
        $this->authorizeManage();

        $product = CatalogProduct::findOrFail($id);
        $product->update(['is_enabled' => ! $product->is_enabled]);
    }

    public function addVariant(): void
    {
        $this->authorizeManage();
        $product = CatalogProduct::findOrFail($this->productId);

        $this->validate([
            'variantPrintletId' => ['required', 'string', 'max:100', 'unique:catalog_variants,printlet_id'],
            'variantLabel' => ['required', 'string', 'max:100'],
        ]);

        $product->variants()->create(['printlet_id' => $this->variantPrintletId, 'label' => $this->variantLabel]);
        $this->reset(['variantPrintletId', 'variantLabel']);
    }

    public function toggleVariant(int $variantId): void
    {
        $this->authorizeManage();

        $variant = CatalogVariant::where('catalog_product_id', $this->productId)->findOrFail($variantId);
        $variant->update(['is_active' => ! $variant->is_active]);
    }

    public function addPrintArea(): void
    {
        $this->authorizeManage();
        $product = CatalogProduct::findOrFail($this->productId);

        $this->validate([
            'areaPrintletId' => ['required', 'string', 'max:100', Rule::unique('catalog_print_areas', 'printlet_id')->where('catalog_product_id', $product->id)],
            'areaKey' => ['required', 'string', 'max:50'],
            'areaName' => ['required', 'string', 'max:100'],
        ]);

        $product->printAreas()->create(['printlet_id' => $this->areaPrintletId, 'key' => $this->areaKey, 'name' => $this->areaName]);
        $this->reset(['areaPrintletId', 'areaKey', 'areaName']);
    }

    public function addTechnique(): void
    {
        $this->authorizeManage();

        $area = CatalogPrintArea::where('catalog_product_id', $this->productId)->findOrFail($this->techniqueAreaId);

        $this->validate([
            'techniquePrintletId' => ['required', 'string', 'max:100'],
            'techniqueName' => ['nullable', 'string', 'max:100'],
            'presets' => ['required', 'array', 'min:1'],
            'presets.*' => ['string', Rule::in(CatalogTechnique::PLACEMENT_PRESETS)],
        ]);

        $area->techniques()->create([
            'printlet_id' => $this->techniquePrintletId,
            'name' => $this->techniqueName ?: null,
            'placement_presets' => array_values($this->presets),
        ]);

        $this->reset(['techniquePrintletId', 'techniqueName']);
        $this->presets = ['center'];
    }

    protected function authorizeView(): void
    {
        abort_unless(Auth::user()?->can('catalog.view') || Auth::user()?->can('catalog.manage'), 403);
    }

    protected function authorizeManage(): void
    {
        abort_unless(Auth::user()?->can('catalog.manage'), 403);
    }

    public function render(): View
    {
        $this->authorizeView();

        return view('livewire.admin.catalog-manager', [
            'products' => CatalogProduct::withCount([
                'variants',
                // Designs ready (or in review) that this product is keeping off sale.
                'listings as waiting_count' => fn ($query) => $query
                    ->whereHas('design', fn ($design) => $design
                        ->whereIn('status', [DesignStatus::SUBMITTED->value, DesignStatus::APPROVED->value])
                        ->whereNull('deactivated_at')
                        ->whereNull('deleted_at'))
                    ->where(fn ($held) => $held
                        ->whereHas('catalogProduct', fn ($product) => $product->where('is_enabled', false))
                        ->orWhereDoesntHave('variants', fn ($variant) => $variant->where('is_active', true)->whereNotNull('price'))),
            ])
                ->when($this->status === 'enabled', fn ($query) => $query->where('is_enabled', true))
                ->when($this->status === 'disabled', fn ($query) => $query->where('is_enabled', false))
                ->when(trim($this->search) !== '', fn ($query) => $query->where('name', 'like', '%'.trim($this->search).'%'))
                ->orderByDesc('waiting_count')
                ->orderBy('name')
                ->get(),
            'selected' => $this->productId
                ? CatalogProduct::with(['variants', 'printAreas.techniques'])->find($this->productId)
                : null,
            'allPresets' => CatalogTechnique::PLACEMENT_PRESETS,
            'canManage' => Auth::user()?->can('catalog.manage'),
            'missingCosts' => ProductionDecisions::catalogProductsMissingCosts(),
        ]);
    }
}
