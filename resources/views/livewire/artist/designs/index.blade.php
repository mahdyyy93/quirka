<div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold text-gray-900">My Designs</h2>
        @can('designs.create')
            <a href="{{ route('artist.designs.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-900 text-white text-sm rounded-full">Upload design</a>
        @endcan
    </div>

    @if (session()->has('message'))
        <div class="mb-4 p-4 text-sm text-green-700 bg-green-100 rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($designs as $design)
            <a href="{{ route('artist.designs.manage', $design) }}" class="block bg-white shadow rounded-lg overflow-hidden">
                <img src="{{ $design->imageUrl() }}" alt="{{ $design->title }}" class="w-full aspect-square object-cover bg-gray-100">
                <div class="p-4">
                    <div class="font-medium text-gray-900">{{ $design->title }}</div>
                    <span class="inline-block mt-2 px-2 py-0.5 text-xs border rounded-full {{ $design->status->badgeClasses() }}">{{ $design->status->label() }}</span>
                    @if ($design->isDeactivated())
                        <span class="inline-block mt-2 text-xs text-gray-500">{{ $design->user_id === auth()->id() ? 'Deactivated' : '(deactivated by artist)' }}</span>
                    @endif
                    <div class="mt-2 text-xs text-gray-500">{{ $design->listings->count() }} {{ Str::plural('product', $design->listings->count()) }}</div>
                </div>
            </a>
        @empty
            <p class="text-sm text-gray-600 col-span-full">You have not uploaded any designs yet.</p>
        @endforelse
    </div>
</div>
