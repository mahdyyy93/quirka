<div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">
    @if (session()->has('message'))
        <div class="p-4 text-sm text-green-700 bg-green-100 rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="bg-white shadow rounded-lg p-6 flex gap-6">
        <img src="{{ $design->imageUrl() }}" alt="{{ $design->title }}" class="w-40 h-40 object-cover rounded bg-gray-100">
        <div class="flex-1">
            <h2 class="text-xl font-bold text-gray-900">{{ $design->title }}</h2>
            <span class="inline-block mt-2 px-2 py-0.5 text-xs border rounded-full {{ $design->status->badgeClasses() }}">{{ $design->status->label() }}</span>
            @if ($design->rejection_reason)
                <p class="mt-2 text-sm text-rose-700">Reason: {{ $design->rejection_reason }}</p>
            @endif
            <p class="mt-2 text-xs text-gray-500">{{ $design->width }} × {{ $design->height }} px</p>

            @if ($editable)
                <button wire:click="submitForReview" class="mt-4 px-4 py-2 bg-gray-900 text-white text-sm rounded-md">Submit for review</button>
                @error('submit') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                @error('status') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
            @endif
        </div>
    </div>

    <div class="bg-white shadow rounded-lg p-6">
        <h3 class="font-semibold text-gray-900 mb-4">Products</h3>
        <div class="divide-y">
            @forelse ($design->listings as $listing)
                <div class="py-3 flex items-start justify-between gap-4">
                    <div>
                        <div class="text-sm font-medium text-gray-900">{{ $listing->catalogProduct->name }}</div>
                        <div class="text-xs text-gray-500">
                            @foreach ($listing->variants as $variant)
                                {{ $variant->catalogVariant->label }}: {{ $variant->price ? number_format($variant->price, 2).' EGP' : 'awaiting cost' }}@if (! $loop->last) · @endif
                            @endforeach
                        </div>
                    </div>
                    @if ($editable)
                        <button wire:click="removeListing({{ $listing->id }})" wire:confirm="Remove this product?" class="text-xs text-red-600">Remove</button>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-600">No products yet.</p>
            @endforelse
        </div>
    </div>

    @if ($editable)
        <div class="bg-white shadow rounded-lg p-6 space-y-4">
            <h3 class="font-semibold text-gray-900">Add a product</h3>

            <select wire:model.live="catalogProductId" class="block w-full rounded-md border-gray-300 sm:text-sm">
                <option value="">Choose a product…</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                @endforeach
            </select>
            @error('catalogProductId') <span class="text-xs text-red-600">{{ $message }}</span> @enderror

            @if ($selectedProduct)
                @foreach ($selectedProduct->printAreas as $area)
                    <div class="border rounded-md p-3">
                        <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
                            <input type="checkbox" wire:model="areas.{{ $area->id }}.enabled" class="rounded border-gray-300">
                            {{ $area->name }}
                        </label>
                        <div class="mt-2 grid grid-cols-2 gap-3">
                            <select wire:model.live="areas.{{ $area->id }}.technique_id" class="rounded-md border-gray-300 sm:text-sm">
                                @foreach ($area->techniques->where('is_active', true) as $technique)
                                    <option value="{{ $technique->id }}">{{ $technique->name ?? 'Technique' }}</option>
                                @endforeach
                            </select>
                            <select wire:model="areas.{{ $area->id }}.placement_preset" class="rounded-md border-gray-300 sm:text-sm">
                                @php($selectedTechnique = $area->techniques->firstWhere('id', (int) ($areas[$area->id]['technique_id'] ?? 0)))
                                @foreach ($selectedTechnique?->placement_presets ?? [] as $preset)
                                    <option value="{{ $preset }}">{{ str_replace('_', ' ', $preset) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endforeach
                @error('areas') <span class="text-xs text-red-600">{{ $message }}</span> @enderror

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-gray-600">Min profit (EGP, optional)</label>
                        <input type="number" step="0.5" wire:model="minProfit" class="mt-1 block w-full rounded-md border-gray-300 sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-600">Max profit (EGP, optional)</label>
                        <input type="number" step="0.5" wire:model="maxProfit" class="mt-1 block w-full rounded-md border-gray-300 sm:text-sm">
                    </div>
                </div>
                @error('profit') <span class="text-xs text-red-600">{{ $message }}</span> @enderror

                <button wire:click="addListing" class="px-4 py-2 bg-gray-900 text-white text-sm rounded-md">Add product</button>
            @endif
        </div>
    @endif
</div>
