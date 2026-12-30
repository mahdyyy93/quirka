<div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6" @if ($mockupsPending) wire:poll.5s @endif>
    @if (session()->has('message'))
        <div class="p-4 text-sm text-green-700 bg-green-100 rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="bg-white shadow rounded-lg p-6 flex gap-6">
        <img src="{{ $design->imageUrl() }}" alt="{{ $design->title }}" class="w-40 h-40 object-cover rounded bg-gray-100">
        <div class="flex-1">
            <h2 class="text-xl font-bold text-gray-900">{{ $design->title }}</h2>
            <span class="inline-block mt-2 px-2 py-0.5 text-xs border rounded-full {{ $design->status->badgeClasses() }}">{{ $design->status->label() }}</span>
            @if ($design->isDeactivated())
                <span class="inline-block mt-2 text-xs text-gray-500">{{ $isOwner ? 'Deactivated: not on sale' : '(deactivated by artist)' }}</span>
            @endif
            @if ($design->rejection_reason)
                <p class="mt-2 text-sm text-rose-700">Reason: {{ $design->rejection_reason }}</p>
            @endif
            <p class="mt-2 text-xs text-gray-500">{{ $design->width }} × {{ $design->height }} px</p>

            @if ($submittable)
                <button wire:click="submitForReview" class="mt-4 px-4 py-2 bg-gray-900 text-white text-sm rounded-full">Submit for review</button>
                @error('submit') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                @error('status') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
            @endif

            <div class="mt-4 flex gap-4 text-sm">
                @if ($isOwner && auth()->user()->can('designs.edit'))
                    @if ($design->isDeactivated())
                        <button wire:click="reactivate" class="text-emerald-700">Reactivate</button>
                    @else
                        <button wire:click="deactivate" class="text-gray-700">Deactivate</button>
                    @endif
                @endif
                @can('designs.delete')
                    <button wire:click="deleteDesign" wire:confirm="Delete this design? It will be removed from your designs and from the gallery. You cannot undo this yourself." class="text-red-600">Delete design</button>
                @endcan
            </div>
        </div>
    </div>

    @can('designs.edit')
        <form wire:submit="saveDetails" class="bg-white shadow rounded-lg p-6 space-y-3">
            <h3 class="font-semibold text-gray-900">Details</h3>
            <div>
                <label class="block text-xs text-gray-600">Title</label>
                <input type="text" wire:model="title" class="mt-1 block w-full rounded-md border-gray-300 sm:text-sm">
                @error('title') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-xs text-gray-600">Description</label>
                <textarea wire:model="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 sm:text-sm"></textarea>
                @error('description') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <button type="submit" class="px-4 py-2 bg-gray-900 text-white text-sm rounded-full">Save details</button>
        </form>
    @endcan

    <div class="bg-white shadow rounded-lg p-6">
        <h3 class="font-semibold text-gray-900 mb-4">Products</h3>
        @unless ($editable)
            <p class="mb-3 text-xs text-gray-500">Products are locked while the design is awaiting review.</p>
        @endunless
        <div class="divide-y">
            @forelse ($design->listings as $listing)
                <div class="py-3" wire:key="listing-{{ $listing->id }}">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <div class="text-sm font-medium text-gray-900">{{ $listing->catalogProduct->name }}</div>
                            <div class="text-xs text-gray-500">
                                @foreach ($listing->variants->where('is_active', true) as $variant)
                                    {{ $variant->catalogVariant->label }}: {{ $variant->price ? number_format($variant->price, 2).' EGP (you earn '.number_format($variant->artist_profit, 2).')' : 'awaiting cost' }}@if (! $loop->last) · @endif
                                @endforeach
                            </div>
                        </div>
                        @if ($editable)
                            <div class="flex gap-3">
                                <button wire:click="editListing({{ $listing->id }})" class="text-xs text-gray-700">Edit</button>
                                <button wire:click="removeListing({{ $listing->id }})" wire:confirm="Remove this product?" class="text-xs text-red-600">Remove</button>
                            </div>
                        @endif
                    </div>

                    @if (! $listing->catalogProduct->isSellable())
                        <p class="mt-2 text-xs text-amber-700">Not on sale: waiting for the shop to approve this product.</p>
                    @elseif ($listing->variants->where('is_active', true)->every(fn ($variant) => $variant->price === null))
                        <p class="mt-2 text-xs text-amber-700">Not on sale: waiting for a print cost.</p>
                    @endif
                    @if ($listing->print_check_error)
                        <p class="mt-2 text-xs text-rose-700">
                            Not on sale: {{ $listing->print_check_error }}
                            Upload a higher-resolution version as a new design.
                        </p>
                    @elseif ($error = collect($mockups[$listing->id])->pluck('error')->filter()->first())
                        <p class="mt-2 text-xs text-rose-700">Mockup failed: {{ $error }}</p>
                    @endif
                    <div class="mt-2 flex flex-wrap items-end gap-3">
                        @foreach ($mockups[$listing->id] as $mockup)
                            <figure class="text-xs text-gray-500">
                                @if ($mockup['url'])
                                    <a href="{{ $mockup['url'] }}" target="_blank" rel="noopener">
                                        <img src="{{ $mockup['url'] }}" alt="{{ $design->title }} on {{ $listing->catalogProduct->name }} {{ $mockup['color'] }}" class="w-32 h-32 object-contain rounded bg-gray-100">
                                    </a>
                                @else
                                    <div class="w-32 h-32 flex items-center justify-center text-center rounded bg-gray-100 p-2">
                                        {{ $mockup['pending'] ? 'Creating mockup…' : ($mockup['failed'] ? 'Mockup failed' : 'No mockup yet') }}
                                    </div>
                                @endif
                                <figcaption class="mt-1 text-center">{{ $mockup['color'] }}</figcaption>
                            </figure>
                        @endforeach
                    </div>
                    @if ($design->artwork_status !== 'ready')
                        <p class="mt-1 text-xs text-gray-500">Mockups are created after you submit the design and the print partner has checked the artwork.</p>
                    @elseif (collect($mockups[$listing->id])->contains('url', null))
                        @can('designs.edit')
                            <button wire:click="refreshPreviews({{ $listing->id }})" class="mt-1 text-xs text-gray-700 underline">Create missing mockups</button>
                        @endcan
                    @endif

                    @if ($editable && $editingListing?->id === $listing->id)
                        <div class="mt-3 space-y-4 rounded-md bg-gray-50 p-4">
                            <p class="text-xs text-gray-500">Changing a print area or technique clears prices until the print cost is confirmed again.</p>
                            @include('livewire.artist.designs.partials.print-areas', ['product' => $editingListing->catalogProduct, 'model' => 'editAreas', 'state' => $editAreas])
                            @error('areas') <span class="text-xs text-red-600">{{ $message }}</span> @enderror

                            <fieldset>
                                <legend class="text-xs text-gray-600">Sizes and colours on sale</legend>
                                <div class="mt-1 grid grid-cols-2 sm:grid-cols-3 gap-2">
                                    @foreach ($editingListing->catalogProduct->variants->where('is_active', true) as $catalogVariant)
                                        <label class="flex items-center gap-2 text-sm text-gray-700" wire:key="variant-{{ $catalogVariant->id }}">
                                            <input type="checkbox" value="{{ $catalogVariant->id }}" wire:model="editVariants" class="rounded border-gray-300">
                                            {{ $catalogVariant->label }}
                                        </label>
                                    @endforeach
                                </div>
                                @error('variants') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </fieldset>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs text-gray-600">Min profit (EGP, empty for your default)</label>
                                    <input type="number" step="0.5" wire:model="editMinProfit" class="mt-1 block w-full rounded-md border-gray-300 sm:text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-600">Max profit (EGP, empty for your default)</label>
                                    <input type="number" step="0.5" wire:model="editMaxProfit" class="mt-1 block w-full rounded-md border-gray-300 sm:text-sm">
                                </div>
                            </div>
                            @error('profit') <span class="text-xs text-red-600">{{ $message }}</span> @enderror

                            <div class="flex gap-3">
                                <button wire:click="saveListing" class="px-4 py-2 bg-gray-900 text-white text-sm rounded-full">Save product</button>
                                <button wire:click="cancelEdit" class="text-sm text-gray-600">Cancel</button>
                            </div>
                        </div>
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
                @foreach ($products->groupBy(fn ($product) => $product->is_enabled ? 'On sale now' : 'Needs approval')->sortKeysDesc() as $group => $groupProducts)
                    <optgroup label="{{ $group }}">
                        @foreach ($groupProducts as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            @error('catalogProductId') <span class="text-xs text-red-600">{{ $message }}</span> @enderror

            @if ($selectedProduct && ! $selectedProduct->is_enabled)
                <p class="text-xs text-amber-700">You can add this product now. It goes on sale once the shop approves it.</p>
            @endif

            @if ($selectedProduct)
                @include('livewire.artist.designs.partials.print-areas', ['product' => $selectedProduct, 'model' => 'areas', 'state' => $areas])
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

                <button wire:click="addListing" class="px-4 py-2 bg-gray-900 text-white text-sm rounded-full">Add product</button>
            @endif
        </div>
    @endif
</div>
