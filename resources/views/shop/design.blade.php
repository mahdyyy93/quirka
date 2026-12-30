<x-app-layout>
    @push('meta')
        <x-share-meta
            :title="$design->title.($design->user ? ' by '.$design->user->name : '')"
            :description="$design->description ?: 'Available on posters, apparel and more, printed on demand and delivered across Egypt.'"
            :image="$design->imageUrl()" />
    @endpush
    <div class="page-wrap grid items-center gap-8 py-8 md:grid-cols-2 lg:gap-14 lg:py-12">
        <div class="flex justify-center rounded-2xl bg-gallery-cream p-4 sm:p-8">
            <img src="{{ $design->imageUrl() }}" alt="{{ $design->title }}" class="max-h-[34rem] max-w-full object-contain shadow-lg">
        </div>

        <div>
            <h1 class="text-3xl font-bold leading-tight tracking-tight text-gallery-charcoal sm:text-4xl">{{ $design->title }}</h1>
            <p class="mt-2 text-lg text-gallery-muted">by @if($design->user)<a href="{{ $design->user->publicProfileUrl() }}" class="font-bold text-gallery-charcoal hover:underline">{{ $design->user->name }}</a>@if($design->user->isFoundingArtist()) <x-founding-artist-badge class="ml-1" />@endif @else Quirka Studio @endif</p>
            @if($design->description)
                <p class="mt-4 leading-relaxed text-gallery-charcoal">{{ $design->description }}</p>
            @endif
            <a href="#products" class="btn-solid mt-7">Choose a product</a>
        </div>
    </div>

    <section id="products" class="scroll-mt-24 pb-14 lg:pb-20" aria-labelledby="products-heading">
        <div class="border-b border-gallery-border text-center">
            <h2 id="products-heading" class="-mb-px inline-block border-b-[3px] border-gallery-brand px-2 pb-3 text-lg font-bold text-gallery-charcoal">Shop {{ $design->listings->count() }} {{ \Illuminate\Support\Str::plural('product', $design->listings->count()) }}</h2>
        </div>
        <ul class="page-wrap mt-8 flex flex-wrap justify-center gap-x-5 gap-y-8">
            @foreach($design->listings as $listing)
                @php
                    $from = $listing->variants->filter->isPurchasable()->map(fn ($v) => (float) $v->price)->min();
                    $mockup = $listing->variants->filter->isPurchasable()->map->preview->first(fn ($preview) => $preview?->isReady() ?? false)?->mockupUrls()[0] ?? null;
                @endphp
                <li class="w-[calc(50%-0.625rem)] sm:w-60">
                    <a href="{{ route('shop.listing', $listing) }}" class="group block focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-brand">
                        <span class="flex aspect-square items-center justify-center overflow-hidden rounded-xl bg-gallery-cream">
                            <img src="{{ $mockup ?? $design->imageUrl() }}" alt="{{ $design->title }} on {{ $listing->catalogProduct->name }}" loading="lazy" class="{{ $mockup ? 'h-full w-full object-cover' : 'h-3/4 w-3/4 object-contain' }} group-hover:scale-[1.03] transition-transform duration-500 ease-out">
                        </span>
                        <span class="mt-3 flex items-center gap-2 font-medium text-gallery-charcoal"><x-product-icon :name="$listing->catalogProduct->name" class="h-5 w-5" />{{ $listing->catalogProduct->name }}</span>
                        @if($from !== null)
                            <span class="mt-1 block font-bold text-gallery-brand-text">from EGP {{ number_format($from, 2) }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
</x-app-layout>
