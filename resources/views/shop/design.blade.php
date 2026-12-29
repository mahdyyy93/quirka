<x-app-layout>
    @push('meta')
        <x-share-meta
            :title="$design->title.($design->user ? ' by '.$design->user->name : '')"
            :description="$design->description ?: 'Available on posters, apparel and more, printed on demand and delivered across Egypt.'"
            :image="$design->imageUrl()" />
    @endpush
    <div class="py-8 lg:py-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid md:grid-cols-2 gap-10">
            <div class="bg-gallery-cream border border-gallery-border">
                <img src="{{ $design->imageUrl() }}" alt="{{ $design->title }}" class="w-full object-contain">
            </div>

            <div>
                <h1 class="font-display text-4xl text-gallery-charcoal leading-tight">{{ $design->title }}</h1>
                <p class="text-sm text-gallery-muted mt-1">by @if($design->user)<a href="{{ route('shop.artist', $design->user) }}" class="hover:underline">{{ $design->user->name }}</a>@if($design->user->isFoundingArtist()) <x-founding-artist-badge class="ml-1" />@endif @else Quirka Studio @endif</p>
                @if($design->description)
                    <p class="mt-4 text-sm text-gallery-charcoal">{{ $design->description }}</p>
                @endif

                <h2 class="mt-8 text-xs uppercase tracking-wider font-semibold text-gallery-muted">Choose a product</h2>
                <ul class="mt-3 divide-y divide-gallery-border border-y border-gallery-border">
                    @foreach($design->listings as $listing)
                        @php $from = $listing->variants->filter->isPurchasable()->map(fn ($v) => (float) $v->price)->min(); @endphp
                        <li>
                            <a href="{{ route('shop.listing', $listing) }}" class="flex items-center justify-between py-4 hover:bg-gallery-cream px-2 transition-colors">
                                <span class="font-medium text-gallery-charcoal">{{ $listing->catalogProduct->name }}</span>
                                @if($from !== null)
                                    <span class="text-sm text-gallery-accent">from EGP {{ number_format($from, 2) }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
