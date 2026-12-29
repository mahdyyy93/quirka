<x-app-layout>
    @php
        $product = $listing->catalogProduct;
        $design = $listing->design;
        $mockups = collect(app(\App\Services\Listings\ListingPreviews::class)->urlsByVariant($listing));
        $fromPrice = $purchasableVariants->map(fn ($v) => (float) $v->price)->min();
    @endphp
    @push('meta')
        <x-share-meta
            :title="$design->title.' on '.$product->name.($design->user ? ' by '.$design->user->name : '')"
            :description="($fromPrice !== null ? 'From EGP '.number_format($fromPrice, 2).'. ' : '').'Printed on demand and delivered across Egypt, cash on delivery available.'"
            :image="$mockups->get($purchasableVariants->first()?->id) ?? $design->imageUrl()"
            type="product" />
    @endpush
    <div class="py-8 lg:py-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid md:grid-cols-2 gap-10">
            <div x-data="{ prices: {{ $purchasableVariants->mapWithKeys(fn ($v) => [$v->id => (float) $v->price])->toJson() }}, mockups: {{ $mockups->toJson() }}, variant: {{ $purchasableVariants->first()->id }}, design: {{ Js::from($design->imageUrl()) }} }" class="contents">
            <div class="bg-gallery-cream border border-gallery-border">
                <img :src="mockups[variant] ?? design" alt="{{ $design->title }} on {{ $product->name }}" class="w-full object-contain">
            </div>

            <div>
                <p class="text-xs uppercase tracking-wider text-gallery-muted"><a href="{{ route('shop.design', $design) }}" class="hover:underline">{{ $design->title }}</a></p>
                <h1 class="font-display text-4xl text-gallery-charcoal leading-tight">{{ $product->name }}</h1>
                <p class="text-sm text-gallery-muted mt-1">by @if($design->user)<a href="{{ route('shop.artist', $design->user) }}" class="hover:underline">{{ $design->user->name }}</a>@if($design->user->isFoundingArtist()) <x-founding-artist-badge class="ml-1" />@endif @else Quirka Studio @endif</p>
                @if($product->description)
                    <p class="mt-4 text-sm text-gallery-charcoal">{{ $product->description }}</p>
                @endif

                @if(session('error'))
                    <div class="mt-4 p-3 text-sm text-red-700 bg-red-50 border border-red-200">{{ session('error') }}</div>
                @endif
                @if(session('success'))
                    <div class="mt-4 p-3 text-sm text-green-700 bg-green-50 border border-green-200">{{ session('success') }}</div>
                @endif

                <form method="POST" action="{{ route('cart.add') }}" class="mt-6 space-y-4">
                    @csrf

                    <div>
                        <label for="listing_variant_id" class="block text-xs uppercase tracking-wider font-medium text-gallery-charcoal mb-1.5">Option</label>
                        <select id="listing_variant_id" name="listing_variant_id" x-model.number="variant" class="w-full bg-white border border-gallery-border rounded-md text-sm px-3 py-2.5">
                            @foreach($purchasableVariants as $variant)
                                <option value="{{ $variant->id }}">{{ $variant->catalogVariant->label }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if($product->requires_phone_model)
                        <div>
                            <label for="phone_model" class="block text-xs uppercase tracking-wider font-medium text-gallery-charcoal mb-1.5">Phone model</label>
                            <select id="phone_model" name="phone_model" required class="w-full bg-white border border-gallery-border rounded-md text-sm px-3 py-2.5">
                                <option value="">Select your phone</option>
                                @foreach($product->phone_models ?? [] as $model)
                                    <option value="{{ $model }}">{{ $model }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="quantity" class="block text-xs uppercase tracking-wider font-medium text-gallery-charcoal mb-1.5">Quantity</label>
                        <input id="quantity" type="number" name="quantity" value="1" min="1" max="99" class="w-24 bg-white border border-gallery-border rounded-md text-sm px-3 py-2.5">
                    </div>

                    <div class="flex items-baseline justify-between border-t border-gallery-border pt-4">
                        <span class="text-xs uppercase tracking-wider text-gallery-muted font-medium">Price</span>
                        <span class="text-2xl font-semibold text-gallery-charcoal">EGP <span x-text="parseFloat(prices[variant]).toFixed(2)"></span></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button type="submit" class="btn-solid w-full">Add to bag</button>
                        <button type="submit" formaction="{{ route('order-now.start') }}" class="w-full border border-gallery-charcoal text-gallery-charcoal rounded-md px-4 py-2.5 text-sm font-semibold uppercase tracking-wider hover:bg-gallery-charcoal hover:text-white transition-colors">Order now</button>
                    </div>
                    @guest
                        <p class="text-xs text-gallery-muted text-center">No account needed — pay cash on delivery.</p>
                    @endguest
                </form>

                @if($siblings->isNotEmpty())
                    <div class="mt-8">
                        <h2 class="text-xs uppercase tracking-wider font-semibold text-gallery-muted">Also available on</h2>
                        <ul class="mt-2 flex flex-wrap gap-2">
                            @foreach($siblings as $sibling)
                                <li><a href="{{ route('shop.listing', $sibling) }}" class="border border-gallery-border px-3 py-1.5 text-sm hover:border-gallery-charcoal">{{ $sibling->catalogProduct->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
            </div>
        </div>
    </div>
</x-app-layout>
