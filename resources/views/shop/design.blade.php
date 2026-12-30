<x-app-layout>
    @push('meta')
        <x-share-meta
            :title="$design->title.($design->user ? ' by '.$design->user->name : '')"
            :description="$design->description ?: 'Available on posters, apparel and more, printed on demand and delivered across Egypt.'"
            :image="$design->imageUrl()" />
    @endpush
    <div class="page-wrap grid gap-8 py-8 md:grid-cols-2 lg:gap-14 lg:py-12">
        <div class="flex items-center justify-center border border-gallery-rule bg-gallery-cream p-4 sm:p-8">
            <img src="{{ $design->imageUrl() }}" alt="{{ $design->title }}" class="max-h-[34rem] max-w-full object-contain">
        </div>

        <div class="flex flex-col justify-between gap-8">
            <h1 class="section-title break-words lg:!text-7xl">{{ $design->title }}</h1>
            <div class="border-t border-gallery-rule pt-5">
            <p class="text-lg text-gallery-muted">by @if($design->user)<a href="{{ $design->user->publicProfileUrl() }}" class="font-bold text-gallery-charcoal hover:underline">{{ $design->user->name }}</a>@if($design->user->isFoundingArtist()) <x-founding-artist-badge class="ml-1" />@endif @else Quirka Studio @endif</p>
            @if($design->description)
                <p class="mt-4 leading-relaxed text-gallery-charcoal">{{ $design->description }}</p>
            @endif
            <a href="#products" class="btn-solid btn-arrow mt-7">Choose a product</a>
            </div>
        </div>
    </div>

    <section id="products" class="page-wrap scroll-mt-32 pb-12 lg:pb-[4.5rem]" aria-labelledby="products-heading">
        <h2 id="products-heading" class="section-title">Shop {{ $design->listings->count() }} {{ \Illuminate\Support\Str::plural('product', $design->listings->count()) }}</h2>
        <ul class="ruled mt-7 grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
            @foreach($design->listings as $listing)
                @php
                    $from = $listing->variants->filter->isPurchasable()->map(fn ($v) => (float) $v->price)->min();
                    $mockup = $listing->variants->filter->isPurchasable()->map->preview->first(fn ($preview) => $preview?->isReady() ?? false)?->mockupUrls()[0] ?? null;
                @endphp
                <li>
                    <a href="{{ route('shop.listing', $listing) }}" class="group block h-full p-2.5 transition-colors hover:bg-gallery-lilac focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gallery-brand sm:p-3.5">
                        <span class="flex aspect-square items-center justify-center overflow-hidden bg-gallery-cream">
                            <img src="{{ $mockup ?? $design->imageUrl() }}" alt="{{ $design->title }} on {{ $listing->catalogProduct->name }}" loading="lazy" class="{{ $mockup ? 'h-full w-full object-cover' : 'h-3/4 w-3/4 object-contain' }}">
                        </span>
                        <span class="mt-3 flex items-center gap-2 font-bold text-gallery-charcoal"><x-product-icon :name="$listing->catalogProduct->name" class="h-5 w-5" />{{ $listing->catalogProduct->name }}</span>
                        @if($from !== null)
                            <span class="mt-1 block font-bold text-gallery-brand-text">from EGP {{ number_format($from, 2) }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
</x-app-layout>
