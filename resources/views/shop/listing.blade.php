<x-app-layout>
    @php
        $product = $listing->catalogProduct;
        $design = $listing->design;
        $mockups = collect(app(\App\Services\Listings\ListingPreviews::class)->urlsByVariant($listing));
        $fromPrice = $purchasableVariants->map(fn ($v) => (float) $v->price)->min();

        /** Each option as colour + the rest (size). Falls back to plain labels when that pair is not unique. */
        $choices = $purchasableVariants->map(function ($variant) {
            $color = $variant->catalogVariant->color();
            $options = collect($variant->catalogVariant->options ?? []);
            $size = $options->pluck('value')->reject(fn ($value) => $value === '' || $value === $color)->implode(' / ');

            return [
                'id' => $variant->id,
                'label' => $variant->catalogVariant->label,
                'price' => (float) $variant->price,
                'color' => $color,
                'hex' => $options->firstWhere('value', $color)['color_hex'] ?? null,
                'size' => $size !== '' || $color !== '' ? $size : $variant->catalogVariant->label,
            ];
        });
        if ($choices->unique(fn ($choice) => $choice['color'].'|'.$choice['size'])->count() !== $choices->count()) {
            $choices = $choices->map(fn ($choice) => [...$choice, 'color' => '', 'hex' => null, 'size' => $choice['label']]);
        }
        $colors = $choices->where('color', '!=', '')->unique('color')->values();
        $sizes = $choices->pluck('size')->filter()->unique()->values();
        $label = 'mb-2 block text-sm font-bold text-gallery-charcoal';
    @endphp
    @push('meta')
        <x-share-meta
            :title="$design->title.' on '.$product->name.($design->user ? ' by '.$design->user->name : '')"
            :description="($fromPrice !== null ? 'From EGP '.number_format($fromPrice, 2).'. ' : '').'Printed on demand and delivered across Egypt, cash on delivery available.'"
            :image="$mockups->get($purchasableVariants->first()?->id) ?? $design->imageUrl()"
            type="product" />
    @endpush
    <div class="page-wrap grid gap-8 py-8 md:grid-cols-2 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] lg:gap-12 lg:py-12"
         x-data="listingPicker({ choices: {{ Js::from($choices->all()) }}, mockups: {{ $mockups->toJson() }}, design: {{ Js::from($design->imageUrl()) }} })">
        <div class="self-start md:sticky md:top-24">
            <div class="flex aspect-square items-center justify-center overflow-hidden border border-gallery-rule bg-gallery-cream">
                <img src="{{ $mockups->get($choices->first()['id']) ?? $design->imageUrl() }}" x-bind:src="image" alt="{{ $design->title }} on {{ $product->name }}" class="h-full w-full object-contain">
            </div>
        </div>

        <div>
            <h1 class="text-4xl font-bold leading-none tracking-tight text-gallery-charcoal sm:text-5xl"><a href="{{ route('shop.design', $design) }}" class="hover:underline">{{ $design->title }}</a> {{ $product->name }}</h1>
            <p class="mt-4 text-gallery-muted">Designed and sold by @if($design->user)<a href="{{ $design->user->publicProfileUrl() }}" class="font-bold text-gallery-charcoal hover:underline">{{ $design->user->name }}</a>@if($design->user->isFoundingArtist()) <x-founding-artist-badge class="ml-1" />@endif @else Quirka Studio @endif</p>

            <p class="mt-6 border-t border-gallery-rule pt-5 text-4xl font-bold tracking-tight text-gallery-brand-text" aria-live="polite">EGP <span x-text="selected.price.toFixed(2)">{{ number_format($choices->first()['price'], 2, '.', '') }}</span></p>

            @if(session('error'))
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</div>
            @endif
            @if(session('success'))
                <div class="mt-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</div>
            @endif

            <form method="POST" action="{{ route('cart.add') }}" class="mt-6 space-y-6">
                @csrf
                <input type="hidden" name="listing_variant_id" value="{{ $choices->first()['id'] }}" x-bind:value="selected.id">

                @if($colors->isNotEmpty())
                    <div role="group" aria-labelledby="color-label">
                        <p id="color-label" class="{{ $label }}">Colour <span class="ms-1 font-normal" x-text="selected.color">{{ $choices->first()['color'] }}</span></p>
                        <div class="flex flex-wrap gap-2.5">
                            @foreach($colors as $color)
                                <button type="button" x-on:click="pickColor({{ Js::from($color['color']) }})" x-bind:aria-pressed="selected.color === {{ Js::from($color['color']) }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                        title="{{ $color['color'] }}" aria-label="{{ $color['color'] }}"
                                        class="{{ $color['hex'] ? 'h-10 w-10 rounded-full border-2 border-gallery-border ring-gallery-brand ring-offset-2 ring-offset-gallery-ivory aria-pressed:ring-2 focus:outline-none focus-visible:ring-2' : 'choice' }}"
                                        @if($color['hex']) style="background-color: {{ $color['hex'] }}" @endif>{{ $color['hex'] ? '' : $color['color'] }}</button>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($sizes->isNotEmpty())
                    <div role="group" aria-labelledby="size-label">
                        <p id="size-label" class="{{ $label }}">{{ $colors->isNotEmpty() ? 'Size' : 'Option' }}</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach($sizes as $size)
                                <button type="button" x-on:click="pickSize({{ Js::from($size) }})" x-bind:aria-pressed="selected.size === {{ Js::from($size) }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                        x-bind:disabled="! offers({{ Js::from($size) }})" class="choice disabled:cursor-not-allowed disabled:opacity-40 disabled:line-through">{{ $size }}</button>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($product->requires_phone_model)
                    <div>
                        <label for="phone_model" class="{{ $label }}">Phone model</label>
                        <select id="phone_model" name="phone_model" required class="w-full border border-gallery-rule bg-white px-3 py-2.5 text-sm focus:border-gallery-brand focus:ring-gallery-brand">
                            <option value="">Select your phone</option>
                            @foreach($product->phone_models ?? [] as $model)
                                <option value="{{ $model }}">{{ $model }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label for="quantity" class="{{ $label }}">Quantity</label>
                    <input id="quantity" type="number" name="quantity" value="1" min="1" max="99" class="w-24 border border-gallery-rule bg-white px-3 py-2.5 text-sm focus:border-gallery-brand focus:ring-gallery-brand">
                </div>

                <div class="space-y-3">
                    <button type="submit" class="btn-solid w-full py-4 text-lg">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h2l2.500 11h10L20 7H6m3 13h.01M16 20h.01" /></svg>
                        Add to cart
                    </button>
                    <button type="submit" formaction="{{ route('order-now.start') }}" class="btn-outline w-full">Order now</button>
                </div>
            </form>

            <div class="mt-6 flex items-start gap-4 border-t border-gallery-rule pt-6 text-sm">
                <svg class="h-7 w-7 shrink-0 text-gallery-brand-text" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h11v10H3V6Zm11 4h4l3 3v3h-7v-6ZM7 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm10 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z" /></svg>
                <div>
                    <p class="font-bold text-gallery-charcoal">Delivery across Egypt</p>
                    <p class="mt-0.5 text-gallery-muted">Printed when you order. <a href="{{ route('legal.shipping') }}" class="underline">Delivery times</a></p>
                    @guest
                        <p class="mt-0.5 text-gallery-muted">No account needed — pay cash on delivery.</p>
                    @endguest
                </div>
            </div>

            @if($product->description)
                <div class="mt-6 border-t border-gallery-rule pt-6">
                    <h2 class="font-bold text-gallery-charcoal">About this product</h2>
                    <p class="mt-2 text-sm leading-relaxed text-gallery-charcoal">{{ $product->description }}</p>
                </div>
            @endif

            @if($siblings->isNotEmpty())
                <div class="mt-6 border-t border-gallery-rule pt-6">
                    <h2 class="font-bold text-gallery-charcoal">Also available on</h2>
                    <ul class="mt-3 flex flex-wrap gap-2">
                        @foreach($siblings as $sibling)
                            <li><a href="{{ route('shop.listing', $sibling) }}" class="choice"><x-product-icon :name="$sibling->catalogProduct->name" class="h-5 w-5" />{{ $sibling->catalogProduct->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
