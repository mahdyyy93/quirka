<div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">
    <div>
        <h2 class="text-xl font-bold text-gray-900">Cost exceptions</h2>
        <p class="mt-1 text-sm text-gray-600">
            Designs are costed from the <a href="{{ route('catalog.index') }}" class="underline">catalog</a>: base cost of the size plus the printing price of each print area.
            Use this page only when one design must cost something different.
        </p>
    </div>

    @if (session()->has('message'))
        <div class="p-4 text-sm text-green-700 bg-green-100 rounded-lg">{{ session('message') }}</div>
    @endif

    <section class="bg-white shadow rounded-lg">
        <h3 class="px-4 pt-4 font-semibold text-gray-900">Overrides</h3>
        <div class="divide-y">
            @forelse ($overrides as $variant)
                @include('livewire.admin.partials.cost-exception-row', ['override' => true])
            @empty
                <p class="p-4 text-sm text-gray-600">No overrides. Every design uses its catalog cost.</p>
            @endforelse
        </div>
    </section>

    <section class="bg-white shadow rounded-lg">
        <div class="p-4 space-y-2">
            <h3 class="font-semibold text-gray-900">Override a design</h3>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search by design or product name" class="w-full rounded-md border-gray-300 text-sm">
        </div>
        <div class="divide-y">
            @foreach ($results as $variant)
                @include('livewire.admin.partials.cost-exception-row', ['override' => false])
            @endforeach
            @if (trim($search) !== '' && $results->isEmpty())
                <p class="p-4 text-sm text-gray-600">No designs match.</p>
            @endif
        </div>
    </section>
</div>
