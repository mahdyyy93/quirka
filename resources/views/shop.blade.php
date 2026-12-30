<x-app-layout>
    @php
        $canSell = ! auth()->check() || (! auth()->user()->isArtist() && ! auth()->user()->hasRole('admin'));
        $selectedProductName = $selectedProductId ? $productTypes->firstWhere('id', $selectedProductId)?->name : null;
        $isFiltered = $search !== '' || $selectedProductId;
        /** Up to three designs for the hero picture, the featured one first. */
        $heroShots = $heroDesign
            ? collect([$heroDesign])->concat($designs->getCollection()->reject(fn ($design) => $design->is($heroDesign)))->take(3)
            : collect();
    @endphp

    {{-- 1. Hero band (search results go straight to the grid) --}}
    @if($search === '')
        <section class="bg-gallery-brand text-white">
            <div class="page-wrap grid items-center gap-10 py-10 lg:py-14 {{ $heroShots->isNotEmpty() ? 'md:grid-cols-2 lg:gap-16' : '' }}">
                @if($heroShots->isNotEmpty())
                    <div class="shots shots-{{ $heroShots->count() }} order-last md:order-first">
                        @foreach($heroShots as $shot)
                            <a href="{{ route('shop.design', $shot) }}" class="shot focus:outline-none focus-visible:ring-4 focus-visible:ring-white" @if($loop->first) data-test="hero-design" @endif aria-label="{{ $shot->title }} by {{ $shot->user->name ?? 'Quirka Studio' }}">
                                <img src="{{ $shot->imageUrl() }}" alt="" @if($loop->first) fetchpriority="high" @endif>
                            </a>
                        @endforeach
                        <span class="sparkle -left-3 -top-2 sm:-left-6" aria-hidden="true">✦</span>
                        <span class="sparkle bottom-2 right-0 sm:right-4" aria-hidden="true">✦</span>
                    </div>
                @endif
                <div>
                    <h1 class="text-4xl font-bold leading-[1.12] tracking-tight sm:text-5xl lg:text-6xl">Art you love, printed to order.</h1>
                    <p class="mt-5 max-w-lg text-lg leading-relaxed">Original work from independent artists. Pick a design, choose the product it goes on, and we make it for you.</p>
                    <div class="mt-8 flex flex-wrap items-center gap-3">
                        <a href="#collection-grid" class="btn-solid">Shop designs</a>
                        @if($canSell)
                            <a href="{{ route('artists.join') }}" class="btn-light">Sell your designs</a>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. Trust band --}}
        <section class="bg-gallery-sand py-5" aria-label="Why Quirka">
            <ul class="page-wrap grid grid-cols-2 gap-x-6 gap-y-3 text-sm lg:grid-cols-4">
                    @foreach([
                        ['Original art by independent artists', 'M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z'],
                        ['Made to order, no waste', 'M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9'],
                        ['Delivered across Egypt', 'M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12'],
                        ['Artists earn on every sale', 'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z'],
                    ] as [$label, $icon])
                        <li class="flex items-center gap-2.5 lg:justify-center">
                            <svg class="h-6 w-6 shrink-0 text-gallery-brand-text" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                            <span class="font-medium text-gallery-charcoal">{{ $label }}</span>
                        </li>
                    @endforeach
            </ul>
        </section>
    @endif

    {{-- 3. All designs (featured first) --}}
    <section class="page-wrap py-12 lg:py-16">
        <div id="collection-grid" class="scroll-mt-32 mb-7 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2">
            @if($search !== '')
                <h1 class="section-title min-w-0 break-words">Results for “{{ $search }}”{{ $selectedProductName ? ' on '.$selectedProductName : '' }}</h1>
            @else
                <h2 class="section-title">{{ $selectedProductName ?? 'All designs' }}</h2>
            @endif
            <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1 text-sm text-gallery-muted">
                <span>{{ $designs->total() }} {{ \Illuminate\Support\Str::plural('design', $designs->total()) }} available</span>
                @if($isFiltered)
                    <a href="{{ route('shop.index') }}#collection-grid" class="font-bold text-gallery-accent hover:underline">See all designs</a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 gap-x-4 gap-y-8 md:grid-cols-3 lg:grid-cols-4 lg:gap-x-5 xl:grid-cols-5">
            @forelse($designs as $design)
                <x-design-card :design="$design" />
            @empty
                <div class="col-span-full rounded-2xl bg-gallery-cream p-8 py-20 text-center">
                    @if($isFiltered)
                        <h3 class="text-2xl font-bold text-gallery-charcoal">Nothing matches yet</h3>
                        <p class="mt-2 text-sm text-gallery-muted">Try another word, or browse every design.</p>
                        <a href="{{ route('shop.index') }}#collection-grid" class="btn-solid mt-6">See all designs</a>
                    @else
                        <h3 class="text-2xl font-bold text-gallery-charcoal">No Designs Currently Available</h3>
                        <p class="mt-2 text-sm text-gallery-muted">New designs are on their way. Please check back soon.</p>
                    @endif
                </div>
            @endforelse
        </div>

        @if($designs->hasPages())
            <div class="mt-14 border-t border-gallery-border pt-8">
                {{ $designs->links() }}
            </div>
        @endif
    </section>

    @if($search === '')
        {{-- 4. Shop by product (from the enabled catalog) --}}
        @if($productTypes->isNotEmpty())
            <section class="bg-gallery-sand py-12 lg:py-16" aria-labelledby="shop-by-product">
                <div class="page-wrap">
                    <h2 id="shop-by-product" class="section-title scroll-mt-24 text-center">Shop by product</h2>
                    <ul class="mt-8 flex flex-wrap justify-center gap-4">
                        @foreach($productTypes as $type)
                            <li>
                                <a href="{{ route('shop.index', ['product' => $type->id]) }}#collection-grid" @if($selectedProductId === $type->id) aria-current="true" @endif
                                   class="flex h-full w-40 flex-col items-center gap-3 rounded-2xl border-2 border-transparent bg-gallery-surface px-4 py-6 text-center text-sm font-bold text-gallery-charcoal hover:border-gallery-brand aria-[current]:border-gallery-brand transition-colors">
                                    <x-product-icon :name="$type->name" class="h-14 w-14" />
                                    {{ $type->name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- 5. Explore artists --}}
        @if($artists->isNotEmpty())
            <section class="page-wrap py-12 lg:py-16" aria-labelledby="explore-artists">
                <h2 id="explore-artists" class="section-title scroll-mt-24">Explore artists</h2>
                <p class="mb-6 mt-1 text-gallery-muted">The independent creators behind the designs.</p>
                    <ul class="flex gap-4 overflow-x-auto pb-2 -mx-4 px-4 sm:mx-0 sm:px-0 snap-x" style="scrollbar-width: none">
                        @foreach($artists as $artist)
                            <li class="snap-start shrink-0 w-64 rounded-2xl border border-gallery-border bg-gallery-surface p-4">
                                <div class="flex items-center gap-3">
                                    @if($artist->hasProfilePhoto())
                                        <x-framed-image :src="$artist->profilePhotoUrl()" :framing="$artist->profile_photo_framing" class="h-12 w-12 shrink-0 rounded-full border border-gallery-border" />
                                    @else
                                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-gallery-cream border border-gallery-border text-sm font-semibold text-gallery-charcoal" aria-hidden="true">
                                            {{ \Illuminate\Support\Str::of($artist->name)->substr(0, 1)->upper() }}
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-bold text-gallery-charcoal truncate"><a href="{{ $artist->publicProfileUrl() }}" class="hover:underline">{{ $artist->name }}</a></p>
                                        <p class="text-xs text-gallery-muted">{{ $artist->works_count }} {{ \Illuminate\Support\Str::plural('design', $artist->works_count) }}</p>
                                    </div>
                                </div>
                                <div class="mt-4 grid grid-cols-3 gap-1.5">
                                    @foreach($artist->designs->take(3) as $work)
                                        <a href="{{ route('shop.design', $work) }}" class="block aspect-square overflow-hidden rounded-lg bg-gallery-cream" aria-label="{{ $work->title }}">
                                            <img src="{{ $work->imageUrl() }}" alt="" loading="lazy" class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
                                        </a>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                </ul>
            </section>
        @endif

        {{-- 6. Invitation to sell --}}
        @if($canSell)
            <section class="bg-gallery-lilac py-14 text-center lg:py-20" @if($artists->isEmpty()) id="explore-artists" @endif>
                <div class="page-wrap">
                    <h2 class="text-3xl font-bold tracking-tight text-gallery-charcoal sm:text-4xl">Are you an artist?</h2>
                    <p class="mx-auto mt-4 max-w-xl text-lg leading-relaxed text-gallery-charcoal">Upload your designs and we print and ship them on a range of products. You earn on every sale.</p>
                    <a href="{{ route('artists.join') }}" class="btn-solid mt-8">Sell your designs</a>
                </div>
            </section>
        @endif
    @endif
</x-app-layout>
