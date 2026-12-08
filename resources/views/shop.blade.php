<x-app-layout>
    <div class="py-8 lg:py-14">
        <div class="max-w-[1520px] mx-auto px-4 sm:px-6 lg:px-8">

            @php
                $canSell = ! auth()->check() || (! auth()->user()->isArtist() && ! auth()->user()->hasRole('admin'));
                $sectionLink = 'text-xs font-semibold uppercase tracking-wider text-gallery-muted hover:text-gallery-charcoal transition-colors whitespace-nowrap';
            @endphp

            {{-- 1. Compact hero: what Quirka is, in two lines --}}
            <section class="mb-8 lg:mb-10 text-center max-w-3xl mx-auto">
                <h1 class="font-serif text-3xl sm:text-4xl lg:text-5xl font-normal leading-tight text-gallery-charcoal tracking-tight">
                    Original art by independent artists, printed &amp; framed to order.
                </h1>
                <p class="mt-4 text-base text-gallery-muted leading-relaxed">
                    Pick a design you love, choose how you want it printed, and we make it in Cairo.
                </p>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <a href="#featured" class="inline-flex items-center justify-center bg-gallery-accent hover:bg-gallery-accent-hover text-white text-xs uppercase tracking-wider font-semibold px-7 py-3.5 rounded-md shadow-sm transition-colors">
                        Shop the gallery
                    </a>
                    @if($canSell)
                        <a href="{{ route('artist-applications.create') }}" class="inline-flex items-center justify-center border border-gallery-border bg-gallery-surface hover:border-gallery-muted text-gallery-charcoal text-xs uppercase tracking-wider font-semibold px-6 py-3.5 rounded-md transition-colors">
                            Sell your designs
                        </a>
                    @endif
                </div>
            </section>

            {{-- 2. Trust strip --}}
            <section class="mb-14 lg:mb-16 border-y border-gallery-border py-4" aria-label="Why Quirka">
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
            @if($featuredProducts->isNotEmpty())
                <section class="mb-14 lg:mb-16" aria-labelledby="shop-by-design">
                    <div class="flex items-end justify-between gap-4 mb-5">
                        <div>
                            <h2 id="shop-by-design" class="font-serif text-2xl sm:text-3xl font-normal text-gallery-charcoal tracking-tight">Shop by design</h2>
                            <p class="text-sm text-gallery-muted mt-1">Every design can be printed on different products.</p>
                        </div>
                        <a href="#collection-grid" class="{{ $sectionLink }}">All designs &rarr;</a>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                        @foreach($featuredProducts->take(8) as $design)
                            @php $designImage = $design->images->first(); @endphp
                            <a href="{{ route('shop.show', $design) }}" class="group relative block aspect-[4/5] overflow-hidden rounded-lg border border-gallery-border bg-gallery-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-muted">
                                @if($designImage)
                                    <img src="{{ Storage::url($designImage->path) }}" alt="{{ $design->title }}" loading="lazy" class="absolute inset-0 w-full h-full object-cover group-hover:scale-[1.04] transition-transform duration-500 ease-out">
                                @endif
                                <div class="absolute inset-x-0 bottom-0 p-3 sm:p-4 pt-12 bg-gradient-to-t from-black/70 to-transparent">
                                    <p class="text-sm font-medium text-white leading-snug line-clamp-1">{{ $design->title }}</p>
                                    <p class="text-xs text-white/75 line-clamp-1">{{ $design->user?->name ?? 'Quirka Studio' }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- 4. Shop by product --}}
            <section class="mb-14 lg:mb-16" aria-labelledby="shop-by-product">
                <div class="flex items-end justify-between gap-4 mb-5">
                    <h2 id="shop-by-product" class="font-serif text-2xl sm:text-3xl font-normal text-gallery-charcoal tracking-tight">Shop by product</h2>
                </div>
                <ul class="flex gap-3 overflow-x-auto pb-1 -mx-4 px-4 sm:mx-0 sm:px-0" style="scrollbar-width: none">
                    @foreach($productTypes as $type)
                        <li class="shrink-0">
                            @if($type['available'])
                                <a href="#collection-grid" class="flex items-center gap-2.5 rounded-full border border-gallery-border bg-gallery-surface hover:border-gallery-muted pl-2 pr-5 py-2 text-sm font-medium text-gallery-charcoal transition-colors">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gallery-cream">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="1"/><rect x="8" y="8" width="8" height="8"/></svg>
                                    </span>
                                    {{ $type['name'] }}
                                </a>
                            @else
                                <span class="flex items-center gap-2.5 rounded-full border border-dashed border-gallery-border pl-2 pr-4 py-2 text-sm text-gallery-muted" aria-disabled="true">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gallery-cream text-xs">&middot;&middot;&middot;</span>
                                    {{ $type['name'] }}
                                    <span class="text-[10px] uppercase tracking-wider">Soon</span>
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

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
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gallery-cream border border-gallery-border text-sm font-semibold text-gallery-charcoal" aria-hidden="true">
                                        {{ \Illuminate\Support\Str::of($artist->name)->substr(0, 1)->upper() }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-gallery-charcoal truncate">{{ $artist->name }}</p>
                                        <p class="text-xs text-gallery-muted">{{ $artist->works_count }} {{ \Illuminate\Support\Str::plural('design', $artist->works_count) }}</p>
                                    </div>
                                </div>
                                <div class="mt-4 grid grid-cols-3 gap-1.5">
                                    @foreach($artist->products->take(3) as $work)
                                        @php $workImage = $work->images->first(); @endphp
                                        <a href="{{ route('shop.show', $work) }}" class="block aspect-square overflow-hidden rounded-md bg-gallery-cream" aria-label="{{ $work->title }}">
                                            @if($workImage)
                                                <img src="{{ Storage::url($workImage->path) }}" alt="" loading="lazy" class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                        @if($canSell)
                            <li class="snap-start shrink-0 w-64">
                                <a href="{{ route('artist-applications.create') }}" class="flex h-full min-h-[11rem] flex-col items-start justify-between rounded-lg border border-dashed border-gallery-border hover:border-gallery-muted p-4 transition-colors">
                                    <span class="text-sm font-medium text-gallery-charcoal">Are you an artist?</span>
                                    <span class="text-xs text-gallery-muted leading-relaxed">Upload your designs and we print, frame and ship them. You earn on every sale.</span>
                                    <span class="{{ $sectionLink }}">Sell your designs &rarr;</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </section>
            @endif


            {{-- Curated Collection Header --}}
            <div id="featured" class="scroll-mt-24"></div>
            <div id="collection-grid" class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-gallery-border pb-6">
                <div>
                    <h2 class="font-serif text-2xl sm:text-3xl font-normal text-gallery-charcoal tracking-tight">Featured products</h2>
                    <p class="text-sm text-gallery-muted mt-1">Custom printed on archival paper, with handcrafted wooden frame options.</p>
                </div>
                <div class="text-xs text-gallery-muted font-medium bg-white px-3.5 py-1.5 rounded-full border border-gallery-border self-start md:self-end">
                    <span>{{ $products->total() }} Works Available</span>
                </div>
            </div>

            {{-- Gallery Grid Component with Quick-Acquisition Modal --}}
            <div
                x-data="{
                    activeProduct: null,
                    quickViewOpen: false,
                    selectedSize: '',
                    selectedColor: '',
                    currentPrice: 0,
                    variantId: null,
                    quantity: 1,
                    isSubmitting: false,

                    openQuickAcquire(prod) {
                        this.activeProduct = prod;
                        this.quantity = 1;

                        if (prod.variants && prod.variants.length > 0) {
                            let firstVar = prod.variants[0];
                            this.selectedSize = firstVar.size;
                            this.selectedColor = firstVar.color;
                            this.currentPrice = firstVar.price;
                            this.variantId = firstVar.id;
                        } else {
                            this.selectedSize = prod.sizes.length > 0 ? prod.sizes[0] : '';
                            this.selectedColor = prod.colors.length > 0 ? prod.colors[0] : '';
                            this.currentPrice = prod.base_price;
                            this.variantId = null;
                        }

                        this.quickViewOpen = true;
                    },

                    updateSelection() {
                        if (!this.activeProduct || !this.activeProduct.variants || this.activeProduct.variants.length === 0) return;

                        let matched = this.activeProduct.variants.find(v =>
                            v.size.toLowerCase() === this.selectedSize.toLowerCase() &&
                            v.color.toLowerCase() === this.selectedColor.toLowerCase()
                        );

                        if (!matched) {
                            matched = this.activeProduct.variants.find(v => v.size.toLowerCase() === this.selectedSize.toLowerCase());
                            if (matched) {
                                this.selectedColor = matched.color;
                            }
                        }

                        if (matched) {
                            this.variantId = matched.id;
                            this.currentPrice = matched.price;
                        }
                    },

                    async submitQuickAdd() {
                        if (this.isSubmitting || !this.activeProduct) return;
                        this.isSubmitting = true;

                        try {
                            const res = await fetch('/cart/' + this.activeProduct.id, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                                },
                                body: JSON.stringify({
                                    quantity: this.quantity,
                                    variant_id: this.variantId,
                                    size: this.selectedSize,
                                    color: this.selectedColor
                                })
                            });

                            const data = await res.json();
                            if (res.ok && data.success) {
                                window.dispatchEvent(new CustomEvent('cart-updated', {
                                    detail: {
                                        cartCount: data.cartCount,
                                        item: data.item,
                                        message: data.message
                                    }
                                }));
                                this.quickViewOpen = false;
                            } else {
                                alert(data.message || 'Unable to add artwork to cart.');
                            }
                        } catch (err) {
                            console.error(err);
                            alert('Network error adding artwork to selection.');
                        } finally {
                            this.isSubmitting = false;
                        }
                    }
                }"
            >
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 lg:gap-8">
                    @forelse($products as $product)
                        @php
                            $firstImage = $product->images->first();
                            $variants = $product->variants;
                            $hasVariants = $variants->isNotEmpty();

                            $uniqueSizes = $hasVariants ? $variants->pluck('size')->unique()->values() : collect();
                            $uniqueColors = $hasVariants ? $variants->pluck('color')->unique()->values() : collect();

                            if (!$hasVariants) {
                                $manualSizes = $product->customizations['sizes'] ?? [];
                                if (is_string($manualSizes)) $manualSizes = array_map('trim', explode(',', $manualSizes));
                                $uniqueSizes = collect($manualSizes);

                                $manualColors = $product->customizations['colors'] ?? [];
                                if (is_string($manualColors)) $manualColors = array_map('trim', explode(',', $manualColors));
                                $uniqueColors = collect($manualColors);
                            }

                            $variantsJson = $hasVariants ? $variants->map(fn($v) => [
                                'id' => $v->id,
                                'size' => $v->size,
                                'color' => $v->color,
                                'price' => (float) $v->price,
                                'sku' => $v->sku,
                            ])->values() : collect();

                            $prodData = [
                                'id' => $product->id,
                                'title' => $product->title,
                                'artist' => $product->user?->name ?? 'Quirka Studio',
                                'slug' => $product->slug,
                                'sku' => $product->sku,
                                'base_price' => (float) $product->price,
                                'image_url' => $firstImage ? Storage::url($firstImage->path) : null,
                                'variants' => $variantsJson,
                                'sizes' => $uniqueSizes,
                                'colors' => $uniqueColors,
                            ];
                        @endphp

                        <div class="group flex flex-col bg-white rounded-lg border border-gallery-border hover:border-gallery-muted/40 hover:shadow-sm transition-all duration-300 overflow-hidden">
                            {{-- Artwork Preview Area --}}
                            <div class="relative aspect-[4/5] bg-[#F9F9F8] overflow-hidden p-6 sm:p-7 flex items-center justify-center">
                                <a href="{{ route('shop.show', $product) }}" class="block w-full h-full relative focus:outline-none" aria-label="View {{ $product->title }}">
                                    @if($firstImage)
                                        <img
                                            src="{{ Storage::url($firstImage->path) }}"
                                            alt="{{ $product->title }}"
                                            loading="lazy"
                                            class="w-full h-full object-contain filter drop-shadow-[0_4px_16px_rgba(0,0,0,0.06)] group-hover:scale-[1.03] transition-transform duration-500 ease-out"
                                        >
                                    @else
                                        <div class="w-full h-full flex flex-col items-center justify-center text-gallery-muted">
                                            <svg class="w-10 h-10 stroke-1 mb-2 text-gallery-muted/60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span class="text-xs uppercase tracking-wider text-gallery-muted">Print Preview</span>
                                        </div>
                                    @endif
                                </a>

                                {{-- Quick View Action Overlay --}}
                                <div class="absolute bottom-3 left-3 right-3 opacity-0 translate-y-1 group-hover:opacity-100 group-hover:translate-y-0 transition-all duration-200 flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="openQuickAcquire({{ json_encode($prodData) }})"
                                        class="flex-1 bg-gallery-charcoal/90 hover:bg-gallery-charcoal text-white text-xs font-medium py-2.5 px-3 rounded-md shadow-sm backdrop-blur-sm transition-colors text-center"
                                    >
                                        Quick Select
                                    </button>
                                    <a
                                        href="{{ route('shop.show', $product) }}"
                                        class="bg-white/95 hover:bg-white text-gallery-charcoal p-2.5 rounded-md border border-gallery-border transition-colors shadow-sm"
                                        title="View Details"
                                        aria-label="View details for {{ $product->title }}"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>

                            {{-- Metadata Area --}}
                            <div class="p-4 sm:p-5 flex flex-col flex-1 justify-between bg-white border-t border-gallery-border/60">
                                <div class="space-y-1">
                                    <h3 class="font-medium text-base text-gallery-charcoal leading-snug line-clamp-1 group-hover:text-gallery-accent transition-colors">
                                        <a href="{{ route('shop.show', $product) }}">
                                            {{ $product->title }}
                                        </a>
                                    </h3>
                                    <p class="text-xs text-gallery-muted">
                                        {{ $product->user?->name ?? 'Quirka Studio' }}
                                    </p>
                                </div>

                                <div class="mt-4 pt-3 border-t border-gallery-border/60 flex items-baseline justify-between">
                                    <div class="text-xs text-gallery-muted">
                                        @if($uniqueSizes->isNotEmpty())
                                            <span>{{ $uniqueSizes->count() }} sizes</span>
                                        @else
                                            <span>Archival Edition</span>
                                        @endif
                                    </div>
                                    <div class="text-base font-semibold text-gallery-charcoal">
                                        <span class="text-xs font-normal text-gallery-muted uppercase">EGP</span>
                                        {{ number_format($product->price, 2) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full text-center py-24 bg-white rounded-xl border border-gallery-border p-8">
                            <span class="text-xs uppercase tracking-wider text-gallery-muted font-medium block mb-2">Exhibition Pending</span>
                            <h3 class="font-serif text-2xl text-gallery-charcoal">No Artworks Currently Available</h3>
                            <p class="text-sm text-gallery-muted mt-2 font-normal">New curated releases are scheduled soon. Please check back shortly.</p>
                        </div>
                    @endforelse
                </div>

                {{-- Contemporary Quick-Acquisition Modal --}}
                <template x-teleport="body">
                    <div
                        x-show="quickViewOpen"
                        x-cloak
                        class="fixed inset-0 z-50 overflow-y-auto"
                        aria-labelledby="modal-title"
                        role="dialog"
                        aria-modal="true"
                    >
                        {{-- Backdrop --}}
                        <div
                            x-show="quickViewOpen"
                            x-transition:enter="ease-out duration-300"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="ease-in duration-200"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            @click="quickViewOpen = false"
                            class="fixed inset-0 bg-gallery-charcoal/40 backdrop-blur-sm transition-opacity"
                        ></div>

                        <div class="flex min-h-screen items-center justify-center p-4 text-center sm:p-0">
                            <div
                                x-show="quickViewOpen"
                                x-transition:enter="ease-out duration-300"
                                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                                x-transition:leave="ease-in duration-200"
                                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                                class="relative transform overflow-hidden bg-white rounded-xl border border-gallery-border text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-2xl"
                            >
                                <button
                                    type="button"
                                    @click="quickViewOpen = false"
                                    class="absolute top-4 right-4 text-gallery-muted hover:text-gallery-charcoal p-2 rounded-full hover:bg-gallery-cream transition-colors z-10"
                                    aria-label="Close modal"
                                >
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>

                                <div class="grid grid-cols-1 md:grid-cols-2">
                                    {{-- Modal Artwork Preview --}}
                                    <div class="bg-[#F9F9F8] p-8 flex items-center justify-center border-b md:border-b-0 md:border-r border-gallery-border">
                                        <template x-if="activeProduct && activeProduct.image_url">
                                            <img :src="activeProduct.image_url" :alt="activeProduct.title" class="max-h-72 object-contain drop-shadow-md">
                                        </template>
                                        <template x-if="activeProduct && !activeProduct.image_url">
                                            <div class="text-gallery-muted text-xs uppercase tracking-wider font-medium">Archival Print</div>
                                        </template>
                                    </div>

                                    {{-- Modal Controls --}}
                                    <div class="p-6 sm:p-8 flex flex-col justify-between space-y-6">
                                        <div class="space-y-1.5">
                                            <span class="text-xs uppercase tracking-wider text-gallery-muted font-semibold">Direct Acquisition</span>
                                            <h3 class="font-serif text-2xl text-gallery-charcoal" x-text="activeProduct ? activeProduct.title : ''"></h3>
                                            <p class="text-xs text-gallery-muted" x-text="activeProduct ? activeProduct.artist : ''"></p>
                                        </div>

                                        {{-- Options --}}
                                        <div class="space-y-4">
                                            <template x-if="activeProduct && activeProduct.sizes && activeProduct.sizes.length > 0">
                                                <div>
                                                    <label class="block text-xs uppercase tracking-wider font-medium text-gallery-charcoal mb-1.5">Print Size</label>
                                                    <select
                                                        x-model="selectedSize"
                                                        @change="updateSelection()"
                                                        class="w-full bg-white border border-gallery-border rounded-md text-xs font-medium text-gallery-charcoal px-3 py-2.5 focus:border-gallery-accent focus:ring-1 focus:ring-gallery-accent"
                                                    >
                                                        <template x-for="sz in activeProduct.sizes" :key="sz">
                                                            <option :value="sz" x-text="sz"></option>
                                                        </template>
                                                    </select>
                                                </div>
                                            </template>

                                            <template x-if="activeProduct && activeProduct.colors && activeProduct.colors.length > 0">
                                                <div>
                                                    <label class="block text-xs uppercase tracking-wider font-medium text-gallery-charcoal mb-1.5">Frame Finish</label>
                                                    <select
                                                        x-model="selectedColor"
                                                        @change="updateSelection()"
                                                        class="w-full bg-white border border-gallery-border rounded-md text-xs font-medium text-gallery-charcoal px-3 py-2.5 focus:border-gallery-accent focus:ring-1 focus:ring-gallery-accent"
                                                    >
                                                        <template x-for="cl in activeProduct.colors" :key="cl">
                                                            <option :value="cl" x-text="cl"></option>
                                                        </template>
                                                    </select>
                                                </div>
                                            </template>

                                            <div class="pt-2 flex items-baseline justify-between border-t border-gallery-border">
                                                <span class="text-xs uppercase tracking-wider text-gallery-muted font-medium">Price</span>
                                                <div class="text-2xl font-semibold text-gallery-charcoal">
                                                    <span class="text-xs font-normal text-gallery-muted uppercase">EGP</span>
                                                    <span x-text="parseFloat(currentPrice).toFixed(2)"></span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Buttons --}}
                                        <div class="space-y-3 pt-2">
                                            <button
                                                type="button"
                                                @click="submitQuickAdd()"
                                                :disabled="isSubmitting"
                                                class="w-full bg-gallery-accent hover:bg-gallery-accent-hover disabled:opacity-50 text-white text-xs uppercase tracking-wider font-semibold py-3.5 rounded-md transition-colors shadow-sm"
                                            >
                                                <span x-show="!isSubmitting">Add Artwork to Bag</span>
                                                <span x-show="isSubmitting">Preparing Artwork...</span>
                                            </button>
                                            <a
                                                :href="'/products/' + (activeProduct ? activeProduct.slug : '')"
                                                class="block text-center text-xs font-medium text-gallery-charcoal hover:text-gallery-accent transition-colors py-1"
                                            >
                                                View Complete Details &amp; Provenance &rarr;
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Gallery Pagination --}}
            @if($products->hasPages())
                <div class="mt-16 pt-8 border-t border-gallery-border">
                    {{ $products->links() }}
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
