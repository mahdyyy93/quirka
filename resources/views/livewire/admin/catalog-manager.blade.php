<div class="w-full p-4 grid grid-cols-1 lg:grid-cols-5 gap-4 lg:h-screen lg:overflow-hidden lg:box-border">
    {{-- Full-screen on desktop: the page itself never scrolls (scrollbar hidden), each pane scrolls on its own. --}}
    <style>
        @media (min-width: 1024px) {
            html, body { overflow: hidden; scrollbar-width: none; }
            html::-webkit-scrollbar, body::-webkit-scrollbar { display: none; }
        }
    </style>
    <div class="bg-white shadow rounded-lg p-4 lg:col-span-2 flex flex-col gap-4 lg:h-full lg:min-h-0">
        <h2 class="font-bold text-gray-900">Catalog products</h2>
        <p class="text-xs text-gray-500">Synced from Printlet. Enabling a product puts the designs waiting on it on sale.</p>
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search products" class="w-full rounded-md border-gray-300 text-sm">
        <div role="radiogroup" aria-label="Filter by status" class="grid grid-cols-3 gap-1 p-1 rounded-lg bg-gray-100 text-xs font-medium">
            @foreach (['all' => 'Both', 'enabled' => 'Enabled', 'disabled' => 'Disabled'] as $value => $label)
                <label class="cursor-pointer">
                    <input type="radio" wire:model.live="status" value="{{ $value }}" class="peer sr-only">
                    <span class="block text-center rounded-md px-3 py-1.5 text-gray-600 transition peer-checked:bg-white peer-checked:text-gray-900 peer-checked:shadow peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-500 hover:text-gray-900">{{ $label }}</span>
                </label>
            @endforeach
        </div>

        {{-- The list scrolls inside its own box, so the page and the details panel stay put. --}}
        <div class="divide-y overflow-y-auto overflow-x-hidden max-h-96 lg:max-h-none lg:flex-1 lg:min-h-0">
            @foreach ($products as $product)
                <div
                    class="py-2 px-2 flex items-center justify-between gap-3 border-s-4 cursor-pointer {{ $productId === $product->id ? 'bg-indigo-50 border-indigo-600' : 'border-transparent hover:bg-gray-50' }}"
                    wire:key="product-{{ $product->id }}"
                    wire:click="selectProduct({{ $product->id }})"
                    wire:keydown.enter="selectProduct({{ $product->id }})"
                    role="button"
                    tabindex="0"
                    @if ($productId === $product->id) aria-current="true" @endif
                >
                    <div class="min-w-0 text-left text-sm {{ $productId === $product->id ? 'font-semibold text-indigo-900' : '' }}">
                        {{ $product->name }}
                        <span class="block text-xs text-gray-500">{{ $product->variants_count }} variants · {{ $product->status }}</span>
                        @if ($missingCosts->has($product->id))
                            <span class="block text-xs text-red-700">{{ $missingCosts[$product->id] }} {{ Str::plural('cost', $missingCosts[$product->id]) }} missing</span>
                        @endif
                        @if ($product->waiting_count)
                            <span class="block text-xs text-amber-700">{{ $product->waiting_count }} {{ Str::plural('design', $product->waiting_count) }} waiting</span>
                        @endif
                    </div>
                    @if ($canManage)
                        <x-production-mark />
                        <button wire:click.stop="toggleEnabled({{ $product->id }})" class="shrink-0 text-xs px-2 py-0.5 rounded-full border {{ $product->is_enabled ? 'bg-emerald-50 text-emerald-800' : 'text-gray-600' }}">
                            {{ $product->is_enabled ? 'Enabled' : 'Disabled' }}
                        </button>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($canManage)
            <form wire:submit.prevent="createProduct" class="space-y-2 border-t pt-4 shrink-0">
                <input type="text" wire:model="printletId" placeholder="Printlet product id" class="w-full rounded-md border-gray-300 text-sm">
                @error('printletId') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                <input type="text" wire:model="name" placeholder="Name" class="w-full rounded-md border-gray-300 text-sm">
                @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                <label class="flex items-center gap-2 text-xs text-gray-700"><input type="checkbox" wire:model.live="requiresPhoneModel"> Requires phone model</label>
                @if ($requiresPhoneModel)
                    <input type="text" wire:model="phoneModels" placeholder="Comma-separated phone models" class="w-full rounded-md border-gray-300 text-sm">
                @endif
                <button class="px-3 py-1.5 bg-gray-900 text-white text-sm rounded-full">Add product</button>
            </form>
        @endif
    </div>

    {{-- Stays in view beside the list; on small screens it scrolls into view when a product is picked. --}}
    <div
        class="lg:col-span-3 space-y-6 lg:h-full lg:min-h-0 lg:overflow-y-auto"
        x-data
        x-on:product-selected.window="if (window.innerWidth < 1024) $nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'start' }))"
    >
        @if ($selected)
            <div class="bg-white shadow rounded-lg p-4 space-y-3">
                <h3 class="font-semibold text-gray-900">{{ $selected->name }} — variants</h3>
                @if (session()->has('message'))
                    <p class="text-sm text-green-700">{{ session('message') }}</p>
                @endif
                <p class="text-xs text-gray-500">Base cost (EGP): what Printlet charges for the blank product in this size, without printing. Each design's cost is the base cost plus the printing price of every print area it uses.</p>
                @foreach ($selected->variants as $variant)
                    <div class="flex items-center justify-between gap-3 text-sm" wire:key="variant-{{ $variant->id }}">
                        <span class="flex-1">{{ $variant->label }} <span class="text-xs text-gray-500">({{ $variant->printlet_id }})</span></span>
                        @if ($canManage)
                            <x-production-mark />
                            <input type="number" step="0.01" wire:model="costs.{{ $variant->id }}" aria-label="Base cost for {{ $variant->label }}" class="w-28 rounded-md border-gray-300 text-sm">
                            <button wire:click="saveCost({{ $variant->id }})" class="text-xs px-2 py-1 bg-gray-900 text-white rounded-md">Save base cost</button>
                            @error("costs.{$variant->id}") <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            <button wire:click="toggleVariant({{ $variant->id }})" class="text-xs {{ $variant->is_active ? 'text-emerald-700' : 'text-gray-500' }}">{{ $variant->is_active ? 'Active' : 'Inactive' }}</button>
                        @endif
                    </div>
                @endforeach
                @if ($canManage)
                    <form wire:submit.prevent="addVariant" class="flex gap-2">
                        <input type="text" wire:model="variantPrintletId" placeholder="Printlet variant id" class="flex-1 rounded-md border-gray-300 text-sm">
                        <input type="text" wire:model="variantLabel" placeholder="Label (e.g. A3 / Black)" class="flex-1 rounded-md border-gray-300 text-sm">
                        <button class="px-3 py-1.5 bg-gray-900 text-white text-sm rounded-full">Add</button>
                    </form>
                    @error('variantPrintletId') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    @error('variantLabel') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                @endif
            </div>

            <div class="bg-white shadow rounded-lg p-4 space-y-3">
                <h3 class="font-semibold text-gray-900">Print areas &amp; techniques</h3>
                <p class="text-xs text-gray-500">Where Printlet gives no printing price, enter one. Enter 0 if printing is included in the base cost.</p>
                @foreach ($selected->printAreas as $area)
                    <div class="border rounded-md p-3 text-sm">
                        <div class="font-medium">{{ $area->name }} <span class="text-xs text-gray-500">({{ $area->key }})</span></div>
                        @foreach ($area->techniques as $technique)
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-gray-600" wire:key="technique-{{ $technique->id }}">
                                <span class="flex-1 min-w-0">{{ $technique->name ?? 'Technique' }}: {{ implode(', ', $technique->placement_presets ?? []) }}</span>
                                @if ($technique->hasPrintletPrice())
                                    <span class="text-gray-700">Printing {{ number_format((float) $technique->printlet_price, 2) }} EGP <span class="text-gray-500">(from Printlet)</span></span>
                                @elseif ($canManage)
                                    <span class="text-gray-500">No price from Printlet</span>
                                    <x-production-mark />
                                    <input type="number" step="0.01" min="0" wire:model="printPrices.{{ $technique->id }}" aria-label="Printing price for {{ $area->name }}, {{ $technique->name ?? 'technique' }}" placeholder="Printing EGP" class="w-28 rounded-md border-gray-300 text-sm">
                                    <button wire:click="savePrintPrice({{ $technique->id }})" class="px-2 py-1 bg-gray-900 text-white rounded-md">Save</button>
                                    @error("printPrices.{$technique->id}") <span class="text-red-600">{{ $message }}</span> @enderror
                                @else
                                    <span class="text-gray-700">{{ $technique->manual_price !== null ? 'Printing '.number_format((float) $technique->manual_price, 2).' EGP' : 'No printing price yet' }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endforeach

                @if ($canManage)
                    <form wire:submit.prevent="addPrintArea" class="flex gap-2">
                        <input type="text" wire:model="areaPrintletId" placeholder="Printlet area id" class="flex-1 rounded-md border-gray-300 text-sm">
                        <input type="text" wire:model="areaKey" placeholder="key" class="w-24 rounded-md border-gray-300 text-sm">
                        <input type="text" wire:model="areaName" placeholder="Name" class="flex-1 rounded-md border-gray-300 text-sm">
                        <button class="px-3 py-1.5 bg-gray-900 text-white text-sm rounded-full">Add area</button>
                    </form>

                    <form wire:submit.prevent="addTechnique" class="space-y-2 border-t pt-3">
                        <select wire:model="techniqueAreaId" class="rounded-md border-gray-300 text-sm">
                            <option value="">Print area…</option>
                            @foreach ($selected->printAreas as $area) <option value="{{ $area->id }}">{{ $area->name }}</option> @endforeach
                        </select>
                        <input type="text" wire:model="techniquePrintletId" placeholder="Printlet technique id" class="rounded-md border-gray-300 text-sm">
                        <input type="text" wire:model="techniqueName" placeholder="Name" class="rounded-md border-gray-300 text-sm">
                        <div class="flex flex-wrap gap-2 text-xs">
                            @foreach ($allPresets as $preset)
                                <label class="flex items-center gap-1"><input type="checkbox" wire:model="presets" value="{{ $preset }}"> {{ $preset }}</label>
                            @endforeach
                        </div>
                        <button class="px-3 py-1.5 bg-gray-900 text-white text-sm rounded-full">Add technique</button>
                    </form>
                @endif
            </div>
        @else
            <p class="text-sm text-gray-600">Select a product to see its variants and print areas.</p>
        @endif
    </div>
</div>
