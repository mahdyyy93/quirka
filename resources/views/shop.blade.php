<x-app-layout>
    <div class="py-8 lg:py-14">
        <div class="max-w-[1520px] mx-auto px-4 sm:px-6 lg:px-8">

            @php
                $canSell = ! auth()->check() || (! auth()->user()->isArtist() && ! auth()->user()->hasRole('admin'));
                $sectionLink = 'text-xs font-semibold uppercase tracking-wider text-gallery-muted hover:text-gallery-charcoal transition-colors whitespace-nowrap';
            @endphp

            {{-- 1. Hero: oversized grotesk, ruled footer with the pitch and CTAs --}}
            <section class="mb-10 lg:mb-14 pt-4 lg:pt-8">
                <h1 class="font-sans font-semibold text-[clamp(3.5rem,12.5vw,11.75rem)] leading-[0.84] tracking-[-0.055em] text-gallery-charcoal">
                    Art, printed<br>&amp; shipped <span class="text-gallery-signal">to order.</span>
                </h1>
                <div class="mt-8 lg:mt-10 pt-4 border-t border-gallery-charcoal grid md:grid-cols-2 gap-6 items-end">
                    <p class="max-w-sm text-[17px] leading-snug text-gallery-charcoal">
                        Original work from independent artists. Pick a design you love, choose the product it is printed on, and we make it to order.
                    </p>
                    <div class="flex flex-wrap items-center gap-3 md:justify-self-end">
                        <a href="#featured" class="btn-solid">Shop the gallery <span aria-hidden="true">&rarr;</span></a>
                        @if($canSell)
                            <a href="{{ route('artists.join') }}" class="inline-flex items-center justify-center border border-gallery-charcoal text-gallery-charcoal hover:bg-gallery-charcoal hover:text-gallery-ivory text-[0.8125rem] font-medium uppercase tracking-[0.06em] px-5 py-[calc(1rem-1px)] transition-colors">
                                Sell your designs
                            </a>
                        @endif
                    </div>
                </div>
            </section>

            {{-- 2. Trust strip --}}
            <section class="mb-14 lg:mb-16 border-y border-gallery-charcoal py-4" aria-label="Why Quirka">
                <ul class="grid grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-3 text-xs text-gallery-muted">
                    @foreach([
                        ['Archival, museum-grade prints', 'M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z'],
                        ['Made to order, no waste', 'M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9'],
                        ['Delivered across Egypt', 'M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12'],
                        ['Artists earn on every sale', 'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z'],
                    ] as [$label, $icon])
                        <li class="flex items-center gap-2.5 lg:justify-center">
                            <svg class="w-5 h-5 shrink-0 text-gallery-charcoal" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                            <span class="font-medium">{{ $label }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- 3. Shop by design (admin-featured designs) --}}
            @if($featuredDesigns->isNotEmpty())
                <section class="mb-14 lg:mb-16" aria-labelledby="shop-by-design">
                    <div class="flex items-end justify-between gap-4 mb-5">
                        <div>
                            <h2 id="shop-by-design" class="font-serif text-2xl sm:text-3xl font-normal text-gallery-charcoal tracking-tight">Shop by design</h2>
                            <p class="text-sm text-gallery-muted mt-1">Every design can be printed on different products.</p>
                        </div>
                        <a href="#collection-grid" class="{{ $sectionLink }}">All designs &rarr;</a>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                        @foreach($featuredDesigns->take(8) as $design)
                            <div class="group relative block aspect-[4/5] overflow-hidden rounded-lg border border-gallery-border bg-gallery-cream focus-within:ring-2 focus-within:ring-gallery-muted">
                                <a href="{{ route('shop.design', $design) }}" class="absolute inset-0 z-0 focus:outline-none" aria-label="View {{ $design->title }}"></a>
                                <img src="{{ $design->imageUrl() }}" alt="{{ $design->title }}" loading="lazy" class="absolute inset-0 w-full h-full object-cover group-hover:scale-[1.04] transition-transform duration-500 ease-out">
                                <div class="pointer-events-none absolute inset-x-0 bottom-0 p-3 sm:p-4 pt-12 bg-gradient-to-t from-black/70 to-transparent">
                                    <p class="text-sm font-medium text-white leading-snug line-clamp-1">{{ $design->title }}</p>
                                    <p class="text-xs text-white/75 line-clamp-1">by @if($design->user)<a href="{{ $design->user->publicProfileUrl() }}" class="pointer-events-auto relative z-10 hover:underline">{{ $design->user->name }}</a>@else Quirka Studio @endif</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- 4. Shop by product (from the enabled catalog) --}}
            @if($productTypes->isNotEmpty())
                <section class="mb-14 lg:mb-16" aria-labelledby="shop-by-product">
                    <div class="flex items-end justify-between gap-4 mb-5">
                        <h2 id="shop-by-product" class="font-serif text-2xl sm:text-3xl font-normal text-gallery-charcoal tracking-tight">Shop by product</h2>
                        @if($selectedProductId)
                            <a href="{{ route('shop.index') }}#collection-grid" class="{{ $sectionLink }}">Clear filter</a>
                        @endif
                    </div>
                    <ul class="flex gap-3 overflow-x-auto pb-1 -mx-4 px-4 sm:mx-0 sm:px-0" style="scrollbar-width: none">
                        @foreach($productTypes as $type)
                            <li class="shrink-0">
                                <a href="{{ route('shop.index', ['product' => $type->id]) }}#collection-grid"
                                   class="flex items-center gap-2.5 border {{ $selectedProductId === $type->id ? 'border-gallery-charcoal' : 'border-gallery-border' }} bg-gallery-surface hover:border-gallery-charcoal px-5 py-3 text-sm font-medium text-gallery-charcoal transition-colors">
                                    {{ $type->name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- 5. Explore artists --}}
            @if($artists->isNotEmpty() || $canSell)
                <section class="mb-14 lg:mb-16" aria-labelledby="explore-artists">
                    <div class="flex items-end justify-between gap-4 mb-5">
                        <div>
                            <h2 id="explore-artists" class="font-serif text-2xl sm:text-3xl font-normal text-gallery-charcoal tracking-tight">Explore artists</h2>
                            <p class="text-sm text-gallery-muted mt-1">The independent creators behind the designs.</p>
                        </div>
                    </div>
                    <ul class="flex gap-4 overflow-x-auto pb-2 -mx-4 px-4 sm:mx-0 sm:px-0 snap-x" style="scrollbar-width: none">
                        @foreach($artists as $artist)
                            <li class="snap-start shrink-0 w-64 rounded-lg border border-gallery-border bg-gallery-surface p-4">
                                <div class="flex items-center gap-3">
                                    @if($artist->hasProfilePhoto())
                                        <x-framed-image :src="$artist->profilePhotoUrl()" :framing="$artist->profile_photo_framing" class="h-10 w-10 shrink-0 rounded-full border border-gallery-border" />
                                    @else
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gallery-cream border border-gallery-border text-sm font-semibold text-gallery-charcoal" aria-hidden="true">
                                            {{ \Illuminate\Support\Str::of($artist->name)->substr(0, 1)->upper() }}
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-gallery-charcoal truncate"><a href="{{ $artist->publicProfileUrl() }}" class="hover:underline">{{ $artist->name }}</a></p>
                                        <p class="text-xs text-gallery-muted">{{ $artist->works_count }} {{ \Illuminate\Support\Str::plural('design', $artist->works_count) }}</p>
                                    </div>
                                </div>
                                <div class="mt-4 grid grid-cols-3 gap-1.5">
                                    @foreach($artist->designs->take(3) as $work)
                                        <a href="{{ route('shop.design', $work) }}" class="block aspect-square overflow-hidden rounded-md bg-gallery-cream" aria-label="{{ $work->title }}">
                                            <img src="{{ $work->imageUrl() }}" alt="" loading="lazy" class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
                                        </a>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                        @if($canSell)
                            <li class="snap-start shrink-0 w-64">
                                <a href="{{ route('artists.join') }}" class="flex h-full min-h-[11rem] flex-col items-start justify-between rounded-lg border border-dashed border-gallery-border hover:border-gallery-muted p-4 transition-colors">
                                    <span class="text-sm font-medium text-gallery-charcoal">Are you an artist?</span>
                                    <span class="text-xs text-gallery-muted leading-relaxed">Upload your designs and we print and ship them on a range of products. You earn on every sale.</span>
                                    <span class="{{ $sectionLink }}">Sell your designs &rarr;</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </section>
            @endif

            <div id="featured" class="scroll-mt-24"></div>
            <div id="collection-grid" class="mb-7 flex items-baseline justify-between gap-4">
                <h2 class="font-display text-4xl sm:text-[2.5rem] font-normal leading-none text-gallery-charcoal">All designs</h2>
                <span class="text-[13px] text-gallery-muted">{{ $designs->total() }} designs available</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-7">
                @forelse($designs as $design)
                    <div class="group">
                        <a href="{{ route('shop.design', $design) }}" class="block relative aspect-[3/4] overflow-hidden bg-gallery-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-charcoal" aria-label="View {{ $design->title }}">
                            <img src="{{ $design->imageUrl() }}" alt="{{ $design->title }}" loading="lazy" class="w-full h-full object-cover saturate-[0.9] group-hover:saturate-[1.2] group-hover:scale-[1.02] transition duration-500 ease-out">
                        </a>
                        <div class="mt-3 flex items-baseline justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="font-display text-[22px] leading-tight text-gallery-charcoal line-clamp-1">
                                    <a href="{{ route('shop.design', $design) }}">{{ $design->title }}</a>
                                </h3>
                                <p class="text-[13px] text-gallery-muted mt-0.5">by @if($design->user)<a href="{{ $design->user->publicProfileUrl() }}" class="hover:underline">{{ $design->user->name }}</a>@else Quirka Studio @endif &middot; {{ $design->listings->count() }} {{ \Illuminate\Support\Str::plural('product', $design->listings->count()) }}</p>
                            </div>
                            @if($design->startingPrice() !== null)
                                <div class="shrink-0 text-sm font-medium text-gallery-accent">from EGP {{ number_format($design->startingPrice(), 2) }}</div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="col-span-full text-center py-24 bg-white rounded-xl border border-gallery-border p-8">
                        <span class="text-xs uppercase tracking-wider text-gallery-muted font-medium block mb-2">Exhibition Pending</span>
                        <h3 class="font-serif text-2xl text-gallery-charcoal">No Designs Currently Available</h3>
                        <p class="text-sm text-gallery-muted mt-2 font-normal">New curated releases are scheduled soon. Please check back shortly.</p>
                    </div>
                @endforelse
            </div>

            @if($designs->hasPages())
                <div class="mt-16 pt-8 border-t border-gallery-border">
                    {{ $designs->links() }}
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
