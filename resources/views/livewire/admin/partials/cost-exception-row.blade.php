@php($catalogCost = $catalogCosts->costOf($variant))
<div class="p-3 flex flex-wrap items-center gap-3 text-sm" wire:key="cost-{{ $variant->id }}">
    <div class="flex-1 min-w-0">
        <div class="font-medium text-gray-900">{{ $variant->listing->design->title }} — {{ $variant->listing->catalogProduct->name }}</div>
        <div class="text-xs text-gray-500">
            {{ $variant->catalogVariant->label }}
            · catalog cost {{ $catalogCost === null ? 'not set' : number_format($catalogCost, 2).' EGP' }}
            · price {{ $variant->price ? number_format($variant->price, 2).' EGP' : 'not set' }}
        </div>
    </div>
    <input type="number" step="0.01" wire:model="costs.{{ $variant->id }}" aria-label="Cost for {{ $variant->listing->design->title }}, {{ $variant->catalogVariant->label }}" class="w-28 rounded-md border-gray-300 text-sm">
    <button wire:click="save({{ $variant->id }})" class="px-3 py-1.5 bg-gray-900 text-white text-xs rounded-full">{{ $override ? 'Save' : 'Override' }}</button>
    @if ($override)
        <button wire:click="useCatalogCost({{ $variant->id }})" wire:confirm="Remove this override and use the catalog cost?" class="text-xs text-gray-700 underline">Use catalog cost</button>
    @endif
    @error("costs.{$variant->id}") <span class="w-full text-xs text-red-600">{{ $message }}</span> @enderror
</div>
