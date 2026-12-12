<div class="max-w-6xl mx-auto py-8 px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white shadow rounded-lg p-4 space-y-4">
        <h2 class="font-bold text-gray-900">Catalog products</h2>
        <p class="text-xs text-gray-500">Printlet sync is not connected yet; add products with their Printlet ids by hand.</p>

        <div class="divide-y">
            @foreach ($products as $product)
                <div class="py-2 flex items-center justify-between">
                    <button wire:click="selectProduct({{ $product->id }})" class="text-left text-sm {{ $productId === $product->id ? 'font-semibold' : '' }}">
                        {{ $product->name }}
                        <span class="block text-xs text-gray-500">{{ $product->variants_count }} variants · {{ $product->status }}</span>
                    </button>
                    @if ($canManage)
                        <button wire:click="toggleEnabled({{ $product->id }})" class="text-xs px-2 py-0.5 rounded-full border {{ $product->is_enabled ? 'bg-emerald-50 text-emerald-800' : 'text-gray-600' }}">
                            {{ $product->is_enabled ? 'Enabled' : 'Disabled' }}
                        </button>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($canManage)
            <form wire:submit.prevent="createProduct" class="space-y-2 border-t pt-4">
                <input type="text" wire:model="printletId" placeholder="Printlet product id" class="w-full rounded-md border-gray-300 text-sm">
                @error('printletId') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                <input type="text" wire:model="name" placeholder="Name" class="w-full rounded-md border-gray-300 text-sm">
                @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                <label class="flex items-center gap-2 text-xs text-gray-700"><input type="checkbox" wire:model.live="requiresPhoneModel"> Requires phone model</label>
                @if ($requiresPhoneModel)
                    <input type="text" wire:model="phoneModels" placeholder="Comma-separated phone models" class="w-full rounded-md border-gray-300 text-sm">
                @endif
                <button class="px-3 py-1.5 bg-gray-900 text-white text-sm rounded-md">Add product</button>
            </form>
        @endif
    </div>

    <div class="lg:col-span-2 space-y-6">
        @if ($selected)
            <div class="bg-white shadow rounded-lg p-4 space-y-3">
                <h3 class="font-semibold text-gray-900">{{ $selected->name }} — variants</h3>
                @foreach ($selected->variants as $variant)
                    <div class="flex items-center justify-between text-sm">
                        <span>{{ $variant->label }} <span class="text-xs text-gray-500">({{ $variant->printlet_id }})</span></span>
                        @if ($canManage)
                            <button wire:click="toggleVariant({{ $variant->id }})" class="text-xs {{ $variant->is_active ? 'text-emerald-700' : 'text-gray-500' }}">{{ $variant->is_active ? 'Active' : 'Inactive' }}</button>
                        @endif
                    </div>
                @endforeach
                @if ($canManage)
                    <form wire:submit.prevent="addVariant" class="flex gap-2">
                        <input type="text" wire:model="variantPrintletId" placeholder="Printlet variant id" class="flex-1 rounded-md border-gray-300 text-sm">
                        <input type="text" wire:model="variantLabel" placeholder="Label (e.g. A3 / Black)" class="flex-1 rounded-md border-gray-300 text-sm">
                        <button class="px-3 py-1.5 bg-gray-900 text-white text-sm rounded-md">Add</button>
                    </form>
                    @error('variantPrintletId') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    @error('variantLabel') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                @endif
            </div>

            <div class="bg-white shadow rounded-lg p-4 space-y-3">
                <h3 class="font-semibold text-gray-900">Print areas &amp; techniques</h3>
                @foreach ($selected->printAreas as $area)
                    <div class="border rounded-md p-3 text-sm">
                        <div class="font-medium">{{ $area->name }} <span class="text-xs text-gray-500">({{ $area->key }})</span></div>
                        @foreach ($area->techniques as $technique)
                            <div class="text-xs text-gray-600 mt-1">{{ $technique->name ?? 'Technique' }}: {{ implode(', ', $technique->placement_presets) }}</div>
                        @endforeach
                    </div>
                @endforeach

                @if ($canManage)
                    <form wire:submit.prevent="addPrintArea" class="flex gap-2">
                        <input type="text" wire:model="areaPrintletId" placeholder="Printlet area id" class="flex-1 rounded-md border-gray-300 text-sm">
                        <input type="text" wire:model="areaKey" placeholder="key" class="w-24 rounded-md border-gray-300 text-sm">
                        <input type="text" wire:model="areaName" placeholder="Name" class="flex-1 rounded-md border-gray-300 text-sm">
                        <button class="px-3 py-1.5 bg-gray-900 text-white text-sm rounded-md">Add area</button>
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
                        <button class="px-3 py-1.5 bg-gray-900 text-white text-sm rounded-md">Add technique</button>
                    </form>
                @endif
            </div>
        @else
            <p class="text-sm text-gray-600">Select a product to see its variants and print areas.</p>
        @endif
    </div>
</div>
