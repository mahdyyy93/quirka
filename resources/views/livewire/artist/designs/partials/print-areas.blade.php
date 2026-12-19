@foreach ($product->printAreas as $area)
    <div class="border rounded-md p-3" wire:key="{{ $model }}-{{ $area->id }}">
        <label class="flex items-center gap-2 text-sm font-medium text-gray-700">
            <input type="checkbox" wire:model="{{ $model }}.{{ $area->id }}.enabled" class="rounded border-gray-300">
            {{ $area->name }}
        </label>
        <div class="mt-2 grid grid-cols-2 gap-3">
            <select wire:model.live="{{ $model }}.{{ $area->id }}.technique_id" class="rounded-md border-gray-300 sm:text-sm">
                @foreach ($area->techniques->where('is_active', true) as $technique)
                    <option value="{{ $technique->id }}">{{ $technique->name ?? 'Technique' }}</option>
                @endforeach
            </select>
            <select wire:model="{{ $model }}.{{ $area->id }}.placement_preset" class="rounded-md border-gray-300 sm:text-sm">
                @php($selectedTechnique = $area->techniques->firstWhere('id', (int) ($state[$area->id]['technique_id'] ?? 0)))
                @foreach ($selectedTechnique?->placement_presets ?? [] as $preset)
                    <option value="{{ $preset }}">{{ str_replace('_', ' ', $preset) }}</option>
                @endforeach
            </select>
        </div>
    </div>
@endforeach
