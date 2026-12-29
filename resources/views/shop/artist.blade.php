<x-app-layout>
    @push('meta')
        <x-share-meta
            :title="$artist->name.' on '.config('app.name', 'Quirka')"
            :description="$application?->short_bio ?: 'Original designs by '.$artist->name.', printed on demand and delivered across Egypt.'"
            :image="$artist->profilePhotoUrl()"
            type="profile" />
    @endpush
    <div class="py-8 lg:py-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <header class="flex items-center gap-5 border-b border-gallery-border pb-8">
                @if($artist->hasProfilePhoto())
                    <img src="{{ $artist->profilePhotoUrl() }}" alt="{{ $artist->name }}" class="h-24 w-24 shrink-0 rounded-full object-cover border border-gallery-border">
                @else
                    <span class="flex h-24 w-24 shrink-0 items-center justify-center rounded-full bg-gallery-cream border border-gallery-border text-3xl font-semibold text-gallery-charcoal" aria-hidden="true">
                        {{ \Illuminate\Support\Str::of($artist->name)->substr(0, 1)->upper() }}
                    </span>
                @endif
                <div class="min-w-0">
                    <h1 class="font-display text-4xl text-gallery-charcoal leading-tight">{{ $artist->name }}</h1>
                    @if($artist->isFoundingArtist())
                        <x-founding-artist-badge class="mt-2" />
                    @endif
                    @if($application?->short_bio)
                        <p class="mt-2 max-w-2xl text-sm text-gallery-charcoal">{{ $application->short_bio }}</p>
                    @endif
                    <p class="mt-2 text-[13px] text-gallery-muted">{{ $designs->total() }} {{ \Illuminate\Support\Str::plural('design', $designs->total()) }}</p>
                </div>
            </header>

            <h2 class="mt-10 mb-5 text-xs uppercase tracking-wider font-semibold text-gallery-muted">Gallery</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-7">
                @forelse($designs as $design)
                    <div class="group">
                        <a href="{{ route('shop.design', $design) }}" class="block relative aspect-[3/4] overflow-hidden bg-gallery-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-charcoal" aria-label="View {{ $design->title }}">
                            <img src="{{ $design->imageUrl() }}" alt="{{ $design->title }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-[1.02] transition duration-500 ease-out">
                        </a>
                        <div class="mt-3 flex items-baseline justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="font-display text-[22px] leading-tight text-gallery-charcoal line-clamp-1">
                                    <a href="{{ route('shop.design', $design) }}">{{ $design->title }}</a>
                                </h3>
                                <p class="text-[13px] text-gallery-muted mt-0.5">{{ $design->listings->count() }} {{ \Illuminate\Support\Str::plural('product', $design->listings->count()) }}</p>
                            </div>
                            @if($design->startingPrice() !== null)
                                <div class="shrink-0 text-sm font-medium text-gallery-accent">from EGP {{ number_format($design->startingPrice(), 2) }}</div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="col-span-full text-sm text-gallery-muted">No artworks on sale yet.</p>
                @endforelse
            </div>

            <div class="mt-10">{{ $designs->links() }}</div>
        </div>
    </div>
</x-app-layout>
