<div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <h2 class="text-xl font-bold text-gray-900 mb-4">Listing print costs</h2>

    @if (session()->has('message'))
        <div class="mb-4 p-4 text-sm text-green-700 bg-green-100 rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="bg-white shadow rounded-lg divide-y">
        @forelse ($variants as $variant)
            <div class="p-3 flex items-center gap-4 text-sm">
                <div class="flex-1">
                    <div class="font-medium text-gray-900">{{ $variant->listing->design->title }} — {{ $variant->listing->catalogProduct->name }}</div>
                    <div class="text-xs text-gray-500">{{ $variant->catalogVariant->label }}{{ $variant->cost_source === 'catalog' ? ' · size cost' : '' }} · price {{ $variant->price ? number_format($variant->price, 2).' EGP' : 'not set' }}</div>
                </div>
                <input type="number" step="0.01" wire:model="costs.{{ $variant->id }}" class="w-28 rounded-md border-gray-300 text-sm">
                <button wire:click="save({{ $variant->id }})" class="px-3 py-1.5 bg-gray-900 text-white text-xs rounded-md">Save</button>
                @error("costs.{$variant->id}") <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
        @empty
            <p class="p-4 text-sm text-gray-600">No listings yet.</p>
        @endforelse
    </div>
</div>
