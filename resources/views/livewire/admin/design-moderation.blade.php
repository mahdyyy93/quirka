<div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-4">
    <h2 class="text-xl font-bold text-gray-900">Design moderation</h2>

    @if (session()->has('message'))
        <div class="p-4 text-sm text-green-700 bg-green-100 rounded-lg">{{ session('message') }}</div>
    @endif
    @error('status') <div class="p-3 text-sm text-red-700 bg-red-100 rounded-lg">{{ $message }}</div> @enderror

    @if ($awaitingCost->isNotEmpty())
        <div class="p-4 text-sm text-amber-800 bg-amber-100 rounded-lg">
            <div class="font-medium">Needs print cost: approved but not in the gallery</div>
            <ul class="mt-1 list-disc ps-5">
                @foreach ($awaitingCost as $design)
                    <li>{{ $design->title }}</li>
                @endforeach
            </ul>
            @can('catalog.manage')
                <a href="{{ route('catalog.index') }}" class="mt-2 inline-block underline">Enter costs in the catalog</a>
            @else
                <p class="mt-2">Ask an admin to enter the print costs.</p>
            @endcan
        </div>
    @endif

    @if ($awaitingProduct->isNotEmpty())
        <div class="p-4 text-sm text-amber-800 bg-amber-100 rounded-lg">
            <div class="font-medium">Needs product approval: approved but not in the gallery</div>
            <ul class="mt-1 list-disc ps-5">
                @foreach ($awaitingProduct as $design)
                    <li>{{ $design->title }}</li>
                @endforeach
            </ul>
            @can('catalog.manage')
                <a href="{{ route('catalog.index') }}" class="mt-2 inline-block underline">Enable products in the catalog</a>
            @else
                <p class="mt-2">Ask an admin to enable the products.</p>
            @endcan
        </div>
    @endif

    @forelse ($designs as $design)
        <div class="bg-white shadow rounded-lg p-4 flex gap-4">
            <img src="{{ $design->imageUrl() }}" alt="{{ $design->title }}" class="w-32 h-32 object-cover rounded bg-gray-100">
            <div class="flex-1">
                <div class="font-medium text-gray-900">
                    {{ $design->title }}
                    @if ($design->isDeactivated())
                        <span class="text-xs font-normal text-gray-500">(deactivated by artist)</span>
                    @endif
                </div>
                <div class="text-xs text-gray-500">by {{ $design->user->name }} · {{ $design->width }} × {{ $design->height }} px</div>
                <div class="text-xs text-gray-500 mt-1">Products: {{ $design->listings->map(fn ($l) => $l->catalogProduct->name)->join(', ') ?: '—' }}</div>

                @if ($rejectingId === $design->id)
                    <div class="mt-3 space-y-2">
                        <textarea wire:model="reason" rows="2" placeholder="Reason shown to the artist" class="w-full rounded-md border-gray-300 text-sm"></textarea>
                        @error('reason') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        <button wire:click="reject" class="px-3 py-1.5 bg-rose-600 text-white text-sm rounded-md">Confirm rejection</button>
                    </div>
                @else
                    <div class="mt-3 flex gap-2">
                        <button wire:click="approve({{ $design->id }})" class="px-3 py-1.5 bg-emerald-600 text-white text-sm rounded-full">Approve</button>
                        <button wire:click="startReject({{ $design->id }})" class="px-3 py-1.5 border text-sm rounded-md">Reject</button>
                    </div>
                @endif
            </div>
        </div>
    @empty
        <p class="text-sm text-gray-600">Nothing is waiting for review.</p>
    @endforelse
</div>
