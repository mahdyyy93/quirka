<x-app-layout>
    @php
        $canSell = ! auth()->check() || (! auth()->user()->isArtist() && ! auth()->user()->hasRole('admin'));
        $selectedProductName = $selectedProductId ? $productTypes->firstWhere('id', $selectedProductId)?->name : null;
        $isFiltered = $search !== '' || $selectedProductId;
    @endphp

    {{-- 1. Hero band (search results go straight to the grid) --}}
    @if($search === '')
        <section class="bg-gallery-lilac text-gallery-charcoal">
            <div class="page-wrap pb-8 pt-10 lg:pt-16">
                <h1 class="headline text-gallery-brand-text">Art you love, printed <em class="!text-gallery-charcoal">to order.</em></h1>
                <div class="foot">
                    <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:gap-10">
                        <p class="max-w-md text-[17px] leading-snug">Original work from independent artists. Pick a design, choose the product it goes on, and we make it for you.</p>
                        @if($heroDesign)
                            <a href="{{ route('shop.design', $heroDesign) }}" data-test="hero-design" class="group flex min-w-0 items-center gap-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-brand">
                                <img src="{{ $heroDesign->imageUrl() }}" alt="" fetchpriority="high" class="h-24 w-[4.5rem] shrink-0 object-cover">
                                <span class="min-w-0 text-sm leading-snug">
                                    <span class="block truncate text-base font-bold group-hover:underline">{{ $heroDesign->title }}</span>
                                    by {{ $heroDesign->user->name ?? 'Quirka Studio' }}
                                </span>
                            </a>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a href="#collection-grid" class="btn-solid btn-arrow">Shop designs</a>
                        @if($canSell)
                            <a href="{{ route('artists.join') }}" class="btn-outline hover:bg-gallery-surface">Sell your designs</a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- 2. All designs (featured first) --}}
    <section class="page-wrap py-12 lg:py-[4.5rem]">
        <div id="collection-grid" class="scroll-mt-32 mb-7 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-2">
            @if($search !== '')
                <h1 class="section-title min-w-0 break-words">Results for “{{ $search }}”{{ $selectedProductName ? ' on '.$selectedProductName : '' }}</h1>
            @else
                <h2 class="section-title">{{ $selectedProductName ?? 'All designs' }}</h2>
            @endif
            <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1 text-sm text-gallery-muted">
                <span>{{ $designs->total() }} {{ \Illuminate\Support\Str::plural('design', $designs->total()) }} available</span>
                @if($isFiltered)
                    <a href="{{ route('shop.index') }}#collection-grid" class="font-bold text-gallery-charcoal underline underline-offset-4">See all designs</a>
                @endif
            </div>
        </div>

        <div class="ruled grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
            @forelse($designs as $design)
                <x-design-card :design="$design" />
            @empty
                <div class="col-span-full px-6 py-20 text-center">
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
            <div class="mt-10">
                {{ $designs->links() }}
            </div>
        @endif
    </section>

    @if($search === '')
        {{-- 3. Shop by product (from the enabled catalog) --}}
        @if($productTypes->isNotEmpty())
            <section class="bg-gallery-sand py-12 lg:py-[4.5rem]" aria-labelledby="shop-by-product">
                <div class="page-wrap">
                    <h2 id="shop-by-product" class="section-title scroll-mt-32">Shop by product</h2>
                    <ul class="ruled mt-8 grid-cols-2 sm:grid-cols-3 lg:grid-cols-4">
                        @foreach($productTypes as $type)
                            <li>
                                <a href="{{ route('shop.index', ['product' => $type->id]) }}#collection-grid" @if($selectedProductId === $type->id) aria-current="true" @endif
                                   class="flex h-full flex-col justify-between gap-10 p-4 text-base font-bold leading-tight text-gallery-charcoal hover:bg-gallery-lilac aria-[current]:bg-gallery-lilac focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gallery-brand transition-colors sm:p-5 sm:text-lg">
                                    <x-product-icon :name="$type->name" class="h-16 w-16 sm:h-20 sm:w-20" />
                                    {{ $type->name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        {{-- 4. Explore artists --}}
        @if($artists->isNotEmpty())
            <section class="page-wrap py-12 lg:py-[4.5rem]" aria-labelledby="explore-artists">
                <h2 id="explore-artists" class="section-title scroll-mt-32">Explore artists</h2>
                <p class="mb-7 mt-3 text-[17px] text-gallery-muted">The independent creators behind the designs.</p>
                    <ul class="flex snap-x overflow-x-auto border-l border-gallery-rule" style="scrollbar-width: none">
                        @foreach($artists as $artist)
                            <li class="w-72 shrink-0 snap-start border-y border-r border-gallery-rule p-4">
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
                                <div class="mt-4 grid grid-cols-3 gap-1">
                                    @foreach($artist->designs->take(3) as $work)
                                        <a href="{{ route('shop.design', $work) }}" class="block aspect-square overflow-hidden bg-gallery-cream" aria-label="{{ $work->title }}">
                                            <img src="{{ $work->imageUrl() }}" alt="" loading="lazy" class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
                                        </a>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                </ul>
            </section>
        @endif

        {{-- 5. Invitation to sell --}}
        @if($canSell)
            <section class="bg-gallery-brand py-12 text-white lg:py-[4.5rem]" @if($artists->isEmpty()) id="explore-artists" @endif>
                <div class="page-wrap">
                    <h2 class="headline">Are you an artist?</h2>
                    <div class="foot">
                        <p class="max-w-md text-[17px] leading-snug">Upload your designs and we print and ship them on a range of products. You earn on every sale.</p>
                        <a href="{{ route('artists.join') }}" class="btn-solid btn-arrow justify-self-start">Sell your designs</a>
                    </div>
                </div>
            </section>
        @endif
    @endif
</x-app-layout>
