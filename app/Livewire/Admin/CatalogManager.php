<?php

namespace App\Livewire\Admin;

use App\Models\CatalogPrintArea;
use App\Models\CatalogProduct;
use App\Models\CatalogTechnique;
use App\Models\CatalogVariant;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Admin view of the catalog mirror. Until the Printlet sync ships (Phase B) rows are entered by hand
 * using the opaque ids from Printlet's catalog.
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
    }

    public function selectProduct(int $id): void
    {
        $this->authorizeView();
        $this->productId = CatalogProduct::findOrFail($id)->id;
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
            'products' => CatalogProduct::withCount('variants')->orderBy('name')->get(),
            'selected' => $this->productId
                ? CatalogProduct::with(['variants', 'printAreas.techniques'])->find($this->productId)
                : null,
            'allPresets' => CatalogTechnique::PLACEMENT_PRESETS,
            'canManage' => Auth::user()?->can('catalog.manage'),
        ]);
    }
}
