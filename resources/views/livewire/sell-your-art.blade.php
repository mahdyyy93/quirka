<div>
    @push('meta')
        <x-share-meta
            title="Sell your art on Quirka"
            description="Put your art on posters, apparel and more with no stock and no upfront cost. We print, deliver across Egypt and pay you via Instapay."
            :image="file_exists(public_path('images/og/sell-your-art.png')) ? asset('images/og/sell-your-art.png') : null" />
    @endpush

    @php
        $breakdown = $this->breakdown;
        $settings = $this->settings;
        $lead = $showcase->first();
    @endphp

    {{-- 1. Hero band --}}
    <section class="bg-gallery-brand text-white">
        <div class="page-wrap grid items-center gap-10 py-10 lg:gap-16 lg:py-16 {{ $showcase->isNotEmpty() ? 'md:grid-cols-2' : '' }}">
            @if($showcase->isNotEmpty())
                <div class="shots shots-{{ $showcase->count() }} order-last md:order-first">
                    @foreach($showcase as $design)
                        <a href="{{ route('shop.design', $design) }}" class="shot" aria-label="{{ $design->title }} by {{ $design->user->name ?? 'Quirka Studio' }}">
                            <img src="{{ $design->imageUrl() }}" alt="">
                        </a>
                    @endforeach
                    <span class="sparkle -left-3 -top-2 sm:-left-6" aria-hidden="true">✦</span>
                    <span class="sparkle bottom-2 right-0 sm:right-4" aria-hidden="true">✦</span>
                </div>
            @endif
            <div>
                @if($foundingSpotsOpen)
                    <p class="mb-4 inline-block rounded-full bg-white/15 px-4 py-1.5 text-sm font-bold">Founding artists wanted</p>
                @endif
                <h1 class="text-4xl font-bold leading-[1.12] tracking-tight sm:text-5xl">We sell your designs</h1>
                <p class="mt-5 max-w-lg text-lg leading-relaxed">No stock and no upfront cost. Upload your designs once, we print each order and deliver it across Egypt, and you earn on every sale.</p>
                <div class="mt-8 flex flex-wrap items-center gap-3">
                    @if($isArtist)
                        <a href="{{ route('designs.index') }}" class="btn-solid">Go to your designs</a>
                    @else
                        <a href="{{ route('artist-applications.create') }}" class="btn-solid">Apply to sell</a>
                    @endif
                    <a href="#earnings" class="btn-light">Estimate your earnings</a>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. How it works --}}
    <section class="bg-gallery-sand py-14 lg:py-20" aria-labelledby="how-it-works">
        <div class="page-wrap">
            <h2 id="how-it-works" class="section-title text-center">How Quirka works</h2>
            <ol class="mt-12 grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                @foreach([
                    'Upload your designs and choose the products they go on. Our team reviews each one before it goes live.',
                    'Customers find your designs and order the product they love.',
                    'We print every order on demand and deliver it, with cash on delivery across Egypt.',
                    'Your profit lands in your Quirka wallet and is paid out to you via Instapay.',
                ] as $step)
                    <li>
                        <span class="step-number" aria-hidden="true">{{ $loop->iteration }}</span>
                        <p class="leading-relaxed text-gallery-charcoal">{{ $step }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 3. One design, many products --}}
    <section class="page-wrap grid items-center gap-12 py-14 md:grid-cols-2 lg:gap-20 lg:py-20" aria-labelledby="products-heading">
        <div>
            <div class="orbit">
                <x-product-mock type="poster" :src="$lead?->imageUrl()" class="!absolute left-[2%] top-[14%] -rotate-6" />
                <x-product-mock type="tee" :src="$lead?->imageUrl()" class="!absolute right-[2%] top-[20%]" />
                <x-product-mock type="keychain" :src="$lead?->imageUrl()" class="!absolute bottom-[4%] left-[36%] rotate-6" />
            </div>
            @if($lead?->user)
                <p class="mt-6 text-center text-sm text-gallery-muted">Artwork by <a href="{{ $lead->user->publicProfileUrl() }}" class="font-bold hover:underline">{{ $lead->user->name }}</a></p>
            @endif
        </div>
        <div>
            <h2 id="products-heading" class="section-title">One design, many products</h2>
            <p class="mt-5 text-lg leading-relaxed text-gallery-charcoal">Upload once and choose what your art appears on. Each piece is printed only when someone orders it, so nothing sits unsold.</p>
            <a href="{{ route('shop.index') }}#shop-by-product" class="mt-6 inline-block text-lg font-bold text-gallery-accent hover:underline">See the products</a>
        </div>
    </section>

    {{-- Founding Artists (only while spots are open; the number is never shown) --}}
    @if($foundingSpotsOpen)
        <section class="page-wrap py-14 lg:py-20" aria-labelledby="founding-heading" data-test="founding-section">
            <x-founding-artist-badge class="mb-4" />
            <h2 id="founding-heading" class="text-2xl sm:text-3xl font-bold text-gallery-charcoal tracking-tight">Become a Founding Artist</h2>
            <p class="mt-3 max-w-2xl text-lg leading-relaxed text-gallery-muted">We're inviting a small group of artists to launch Quirka with us. Founding Artists get:</p>
            <div class="mt-7 rounded-3xl bg-gallery-brand text-white p-6 sm:p-9 flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-6" data-test="founding-free-sample">
                <flux:icon.gift class="size-12 sm:size-16 shrink-0" />
                <div>
                    <h3 class="font-sans font-semibold text-2xl sm:text-4xl leading-tight tracking-tight">A free printed sample</h3>
                    <p class="mt-2 max-w-2xl text-base leading-snug">After your first sale, we print one of your designs for you, free, so you can see and share the real thing.</p>
                </div>
            </div>
            <ul class="mt-5 grid md:grid-cols-2 gap-4">
                @foreach([
                    ['A permanent badge', 'A Founding Artist badge on your shop and next to your name on every design, for good.'],
                    ['Featured at launch', 'Your designs get priority placement on the Quirka homepage when we launch.'],
                ] as [$perk, $detail])
                    <li class="rounded-2xl bg-gallery-cream p-6">
                        <h3 class="text-lg font-bold text-gallery-charcoal">{{ $perk }}</h3>
                        <p class="text-sm text-gallery-muted mt-1">{{ $detail }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- 4. Earnings calculator --}}
    <section id="earnings" class="scroll-mt-16 bg-gallery-lilac py-14 lg:py-20" aria-labelledby="earnings-heading">
        <div class="page-wrap">
            <div class="mb-8 text-center">
                <h2 id="earnings-heading" class="section-title">What could you earn?</h2>
                <p class="mt-3 text-gallery-charcoal">You set your own profit. We add the print cost and Quirka's cut to get the customer price.</p>
            </div>

            @if($this->products->isEmpty())
                <div class="rounded-2xl bg-gallery-surface p-8 text-center">
                    <p class="text-lg font-semibold text-gallery-charcoal">Product prices coming soon</p>
                    <p class="text-sm text-gallery-muted mt-1">We're finalising print costs with our print partner. Apply now and you'll be ready on day one.</p>
                </div>
            @else
                <div class="grid lg:grid-cols-2 gap-4">
                    <div class="rounded-2xl bg-gallery-surface p-6 sm:p-8 space-y-5">
                        <label class="block">
                            <span class="block text-sm font-bold text-gallery-charcoal mb-1.5">Product</span>
                            <select wire:model.live="productId" class="w-full rounded-lg border-2 border-gallery-border bg-gallery-surface px-3 py-2.5 text-sm text-gallery-charcoal focus:border-gallery-brand focus:ring-gallery-brand">
                                @foreach($this->products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }} (print from EGP {{ number_format((float) $product->from_cost, 2) }})</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="block">
                            <span class="block text-sm font-bold text-gallery-charcoal mb-1.5">Your profit per sale (EGP)</span>
                            <input type="number" inputmode="decimal" step="1"
                                   min="{{ (float) $settings->artist_profit_floor }}" max="{{ (float) $settings->artist_profit_ceiling }}"
                                   wire:model.live.debounce.400ms="profit"
                                   class="w-full rounded-lg border-2 border-gallery-border bg-gallery-surface px-3 py-2.5 text-sm text-gallery-charcoal focus:border-gallery-brand focus:ring-gallery-brand">
                            <span class="block text-xs text-gallery-muted mt-1">Between EGP {{ number_format((float) $settings->artist_profit_floor, 2) }} and EGP {{ number_format((float) $settings->artist_profit_ceiling, 2) }}.</span>
                        </label>

                        <label class="block">
                            <span class="block text-sm font-bold text-gallery-charcoal mb-1.5">Sales per month</span>
                            <input type="number" inputmode="numeric" step="1"
                                   min="{{ \App\Livewire\SellYourArt::MIN_SALES_PER_MONTH }}" max="{{ \App\Livewire\SellYourArt::MAX_SALES_PER_MONTH }}"
                                   wire:model.live.debounce.400ms="salesPerMonth"
                                   class="w-full rounded-lg border-2 border-gallery-border bg-gallery-surface px-3 py-2.5 text-sm text-gallery-charcoal focus:border-gallery-brand focus:ring-gallery-brand">
                        </label>
                    </div>

                    <div class="rounded-2xl bg-gallery-surface p-6 sm:p-8 flex flex-col justify-between gap-6" aria-live="polite">
                        @if($breakdown)
                            <dl class="grid grid-cols-2 gap-4">
                                <div>
                                    <dt class="text-sm font-bold text-gallery-charcoal">Customer price</dt>
                                    <dd class="text-2xl font-semibold text-gallery-charcoal mt-1" data-test="customer-price">EGP {{ number_format($breakdown->unitPrice, 2) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-bold text-gallery-charcoal">You earn per sale</dt>
                                    <dd class="text-2xl font-semibold text-gallery-brand-text mt-1" data-test="earnings-per-sale">EGP {{ number_format($breakdown->artistProfit, 2) }}</dd>
                                </div>
                            </dl>
                            <div class="pt-4 border-t border-gallery-border">
                                <p class="text-sm font-bold text-gallery-charcoal">Estimated monthly earnings</p>
                                <p class="text-[clamp(2.25rem,5vw,3.5rem)] font-semibold leading-none tracking-tight text-gallery-brand-text mt-2" data-test="monthly-earnings">EGP {{ number_format($this->monthlyEarnings, 2) }}</p>
                                <p class="text-xs text-gallery-muted mt-2">{{ (int) $salesPerMonth }} {{ Str::plural('sale', (int) $salesPerMonth) }} &times; EGP {{ number_format($breakdown->artistProfit, 2) }}. Prices shown start from the product's lowest print cost; shipping is extra.</p>
                            </div>
                        @endif
                        @if($this->maxReferralWaivePercent > 0)
                            <p class="text-sm text-gallery-charcoal">
                                <span class="font-semibold">Bring your own buyers:</span> keep up to {{ $this->maxReferralWaivePercent }}% of Quirka's cut when you bring buyers with your link.
                            </p>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- 5. Tools you get --}}
    <section class="page-wrap py-14 lg:py-20" aria-labelledby="tools-heading" data-test="tools-section">
        <h2 id="tools-heading" class="section-title text-center">Tools you get</h2>
        <ul class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach([
                    ['Your own shop page', 'A gallery page with your photo, bio and every design, ready to share.'],
                    ['Referral link & perks', 'Share your link and get credit for the buyers you bring.'.($this->maxReferralWaivePercent > 0 ? ' Bring enough and keep up to '.$this->maxReferralWaivePercent.'% of Quirka\'s cut on your sales.' : '')],
                    ['Your own discount codes', 'Create codes for your followers, paid from your profit, with limits you control.'],
                    ['Sale emails', 'An instant email for your first sale, then a daily summary whenever you sell.'],
                    ['Wallet & Instapay payouts', 'See every sale and payout. Earnings clear '.(int) $settings->payout_holding_days.' days after delivery and are paid via Instapay.'],
                    ['Your own pricing', 'Set the profit you want per item, within Quirka\'s limits, and see the customer price instantly.'],
                ] as [$tool, $detail])
                <li class="rounded-2xl border border-gallery-border bg-gallery-surface p-6">
                    <h3 class="text-lg font-bold text-gallery-charcoal">{{ $tool }}</h3>
                    <p class="mt-2 leading-relaxed text-gallery-muted">{{ $detail }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- 6. Questions --}}
    <section class="bg-gallery-cream py-14 lg:py-20" aria-labelledby="faq">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <h2 id="faq" class="section-title mb-8 text-center">Questions</h2>
            <div class="space-y-3">
                @foreach([
                    ['Do I keep the rights to my art?', 'Yes. Your designs stay yours. Quirka only prints and sells them on the products you choose.'],
                    ['When do I get paid?', 'Your profit on an order is released '.(int) $settings->payout_holding_days.' days after it is delivered, then paid out to you via Instapay.'],
                    ['Do I handle printing or delivery?', 'No. Quirka handles printing, packaging, delivery and cash collection. You focus on your art.'],
                ] as [$question, $answer])
                    <details class="group rounded-2xl bg-gallery-surface px-6 py-5">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-bold text-gallery-charcoal [&::-webkit-details-marker]:hidden">
                            {{ $question }}
                            <svg class="h-5 w-5 shrink-0 text-gallery-brand-text transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m6 9 6 6 6-6" /></svg>
                        </summary>
                        <p class="mt-3 leading-relaxed text-gallery-muted">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 7. Closing call to action --}}
    <section class="page-wrap py-16 text-center lg:py-24">
        <h2 class="text-3xl font-bold tracking-tight text-gallery-charcoal sm:text-4xl">Ready to sell your art?</h2>
        <p class="mt-3 text-gallery-muted">It takes a few minutes to apply. No fees, no stock, no upfront cost.</p>
        <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
            @if($isArtist)
                <a href="{{ route('designs.index') }}" class="btn-solid">Go to your designs</a>
            @else
                <a href="{{ route('artist-applications.create') }}" class="btn-solid">Apply to sell</a>
            @endif
            <x-whatsapp-button message="Hi Quirka, I'm an artist interested in selling on Quirka." />
        </div>
    </section>
</div>
