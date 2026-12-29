<div class="py-8 lg:py-14">
    @push('meta')
        <x-share-meta
            title="Sell your art on Quirka"
            description="Put your art on posters, apparel and more with no stock and no upfront cost. We print, deliver across Egypt and pay you via Instapay."
            :image="file_exists(public_path('images/og/sell-your-art.png')) ? asset('images/og/sell-your-art.png') : null" />
    @endpush
    <div class="max-w-[1520px] mx-auto px-4 sm:px-6 lg:px-8">

        @php
            $breakdown = $this->breakdown;
            $settings = $this->settings;
            $ctaOutline = 'inline-flex items-center justify-center border border-gallery-charcoal text-gallery-charcoal hover:bg-gallery-charcoal hover:text-gallery-ivory text-[0.8125rem] font-medium uppercase tracking-[0.06em] px-5 py-[calc(1rem-1px)] transition-colors';
        @endphp

        {{-- 1. Hero --}}
        <section class="mb-14 lg:mb-16 pt-4 lg:pt-8">
            <p class="text-xs font-semibold uppercase tracking-wider text-gallery-muted mb-4">For artists @if($foundingSpotsOpen)&middot; Founding artists wanted @endif</p>
            <h1 class="font-sans font-semibold text-[clamp(2.75rem,8vw,7.5rem)] leading-[0.88] tracking-[-0.05em] text-gallery-charcoal">
                Sell your art on posters, apparel &amp; more, <span class="text-gallery-signal">with no stock and no upfront cost.</span>
            </h1>
            <div class="mt-8 lg:mt-10 pt-4 border-t border-gallery-charcoal grid md:grid-cols-2 gap-6 items-end">
                <p class="max-w-md text-[17px] leading-snug text-gallery-charcoal">
                    Upload your designs once. We print each order on demand, deliver it across Egypt, and you earn on every sale.
                </p>
                <div class="flex flex-wrap items-center gap-3 md:justify-self-end">
                    @if($isArtist)
                        <a href="{{ route('designs.index') }}" class="btn-solid">Go to your designs <span aria-hidden="true">&rarr;</span></a>
                    @else
                        <a href="{{ route('artist-applications.create') }}" class="btn-solid">Apply to sell <span aria-hidden="true">&rarr;</span></a>
                    @endif
                    <a href="#earnings" class="{{ $ctaOutline }}">Estimate your earnings</a>
                </div>
            </div>
        </section>

        {{-- 2. How it works --}}
        <section class="mb-14 lg:mb-16" aria-labelledby="how-it-works">
            <h2 id="how-it-works" class="font-serif text-2xl sm:text-3xl font-normal text-gallery-charcoal tracking-tight mb-5">How it works</h2>
            <ol class="grid md:grid-cols-3 border-y border-gallery-charcoal divide-y md:divide-y-0 md:divide-x divide-gallery-border">
                @foreach([
                    ['Upload your designs', 'Add your artwork and choose which products it goes on. Our team reviews each design before it goes live.'],
                    ['We print & ship', 'Every order is printed on demand and delivered to the customer, with cash on delivery across Egypt.'],
                    ['Get paid via Instapay', 'Your profit on each sale lands in your Quirka wallet and is paid out to you via Instapay.'],
                ] as $index => [$title, $body])
                    <li class="py-6 md:px-6 first:md:pl-0 last:md:pr-0">
                        <span class="block text-xs font-semibold uppercase tracking-wider text-gallery-accent mb-2">Step {{ $index + 1 }}</span>
                        <h3 class="text-lg font-semibold text-gallery-charcoal mb-1">{{ $title }}</h3>
                        <p class="text-sm leading-relaxed text-gallery-muted">{{ $body }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Founding Artists (only while spots are open; the number is never shown) --}}
        @if($foundingSpotsOpen)
            <section class="mb-14 lg:mb-16 border border-gallery-charcoal p-6 sm:p-8" aria-labelledby="founding-heading" data-test="founding-section">
                <x-founding-artist-badge class="mb-4" />
                <h2 id="founding-heading" class="font-serif text-2xl sm:text-3xl font-normal text-gallery-charcoal tracking-tight">Become a Founding Artist</h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-gallery-muted">We're inviting a small group of artists to launch Quirka with us. Founding Artists get:</p>
                <div class="mt-5 bg-gallery-accent text-white p-5 sm:p-7 flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-6" data-test="founding-free-sample">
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
                        <li class="border-t border-gallery-border pt-3">
                            <h3 class="font-semibold text-gallery-charcoal">{{ $perk }}</h3>
                            <p class="text-sm text-gallery-muted mt-1">{{ $detail }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Tools you get --}}
        <section class="mb-14 lg:mb-16" aria-labelledby="tools-heading" data-test="tools-section">
            <h2 id="tools-heading" class="font-serif text-2xl sm:text-3xl font-normal text-gallery-charcoal tracking-tight mb-5">Tools you get</h2>
            <ul class="grid sm:grid-cols-2 lg:grid-cols-3 gap-px bg-gallery-border border border-gallery-border">
                @foreach([
                    ['Your own shop page', 'A gallery page with your photo, bio and every design, ready to share.'],
                    ['Referral link & perks', 'Share your link and get credit for the buyers you bring.'.($this->maxReferralWaivePercent > 0 ? ' Bring enough and keep up to '.$this->maxReferralWaivePercent.'% of Quirka\'s cut on your sales.' : '')],
                    ['Your own discount codes', 'Create codes for your followers, paid from your profit, with limits you control.'],
                    ['Sale emails', 'An instant email for your first sale, then a daily summary whenever you sell.'],
                    ['Wallet & Instapay payouts', 'See every sale and payout. Earnings clear '.(int) $settings->payout_holding_days.' days after delivery and are paid via Instapay.'],
                    ['Your own pricing', 'Set the profit you want per item, within Quirka\'s limits, and see the customer price instantly.'],
                ] as [$tool, $detail])
                    <li class="bg-gallery-canvas p-5">
                        <h3 class="font-semibold text-gallery-charcoal">{{ $tool }}</h3>
                        <p class="text-sm text-gallery-muted mt-1 leading-relaxed">{{ $detail }}</p>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- 3. Earnings calculator --}}
        <section id="earnings" class="mb-14 lg:mb-16 scroll-mt-24" aria-labelledby="earnings-heading">
            <div class="mb-5">
                <h2 id="earnings-heading" class="font-serif text-2xl sm:text-3xl font-normal text-gallery-charcoal tracking-tight">What could you earn?</h2>
                <p class="text-sm text-gallery-muted mt-1">You set your own profit. We add the print cost and Quirka's cut to get the customer price.</p>
            </div>

            @if($this->products->isEmpty())
                <div class="rounded-lg border border-gallery-border bg-gallery-surface p-8 text-center">
                    <p class="text-lg font-semibold text-gallery-charcoal">Product prices coming soon</p>
                    <p class="text-sm text-gallery-muted mt-1">We're finalising print costs with our print partner. Apply now and you'll be ready on day one.</p>
                </div>
            @else
                <div class="grid lg:grid-cols-2 gap-4">
                    <div class="rounded-lg border border-gallery-border bg-gallery-surface p-6 space-y-5">
                        <label class="block">
                            <span class="block text-xs font-semibold uppercase tracking-wider text-gallery-muted mb-1.5">Product</span>
                            <select wire:model.live="productId" class="w-full rounded-md border border-gallery-border bg-gallery-surface px-3 py-2 text-sm text-gallery-charcoal focus:border-gallery-charcoal focus:ring-gallery-charcoal">
                                @foreach($this->products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }} (print from EGP {{ number_format((float) $product->from_cost, 2) }})</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="block">
                            <span class="block text-xs font-semibold uppercase tracking-wider text-gallery-muted mb-1.5">Your profit per sale (EGP)</span>
                            <input type="number" inputmode="decimal" step="1"
                                   min="{{ (float) $settings->artist_profit_floor }}" max="{{ (float) $settings->artist_profit_ceiling }}"
                                   wire:model.live.debounce.400ms="profit"
                                   class="w-full rounded-md border border-gallery-border bg-gallery-surface px-3 py-2 text-sm text-gallery-charcoal focus:border-gallery-charcoal focus:ring-gallery-charcoal">
                            <span class="block text-xs text-gallery-muted mt-1">Between EGP {{ number_format((float) $settings->artist_profit_floor, 2) }} and EGP {{ number_format((float) $settings->artist_profit_ceiling, 2) }}.</span>
                        </label>

                        <label class="block">
                            <span class="block text-xs font-semibold uppercase tracking-wider text-gallery-muted mb-1.5">Sales per month</span>
                            <input type="number" inputmode="numeric" step="1"
                                   min="{{ \App\Livewire\SellYourArt::MIN_SALES_PER_MONTH }}" max="{{ \App\Livewire\SellYourArt::MAX_SALES_PER_MONTH }}"
                                   wire:model.live.debounce.400ms="salesPerMonth"
                                   class="w-full rounded-md border border-gallery-border bg-gallery-surface px-3 py-2 text-sm text-gallery-charcoal focus:border-gallery-charcoal focus:ring-gallery-charcoal">
                        </label>
                    </div>

                    <div class="rounded-lg border border-gallery-charcoal bg-gallery-cream p-6 flex flex-col justify-between gap-6" aria-live="polite">
                        @if($breakdown)
                            <dl class="grid grid-cols-2 gap-4">
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wider text-gallery-muted">Customer price</dt>
                                    <dd class="text-2xl font-semibold text-gallery-charcoal mt-1" data-test="customer-price">EGP {{ number_format($breakdown->unitPrice, 2) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wider text-gallery-muted">You earn per sale</dt>
                                    <dd class="text-2xl font-semibold text-gallery-accent mt-1" data-test="earnings-per-sale">EGP {{ number_format($breakdown->artistProfit, 2) }}</dd>
                                </div>
                            </dl>
                            <div class="pt-4 border-t border-gallery-charcoal">
                                <p class="text-xs font-semibold uppercase tracking-wider text-gallery-muted">Estimated monthly earnings</p>
                                <p class="text-[clamp(2.25rem,5vw,3.5rem)] font-semibold leading-none tracking-tight text-gallery-charcoal mt-2" data-test="monthly-earnings">EGP {{ number_format($this->monthlyEarnings, 2) }}</p>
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
        </section>

        {{-- 4. FAQ --}}
        <section class="mb-14 lg:mb-16" aria-labelledby="faq">
            <h2 id="faq" class="font-serif text-2xl sm:text-3xl font-normal text-gallery-charcoal tracking-tight mb-5">Questions</h2>
            <dl class="border-t border-gallery-charcoal divide-y divide-gallery-border">
                @foreach([
                    ['Do I keep the rights to my art?', 'Yes. Your designs stay yours. Quirka only prints and sells them on the products you choose.'],
                    ['When do I get paid?', 'Your profit on an order is released '.(int) $settings->payout_holding_days.' days after it is delivered, then paid out to you via Instapay.'],
                    ['Do I handle printing or delivery?', 'No. Quirka handles printing, packaging, delivery and cash collection. You focus on your art.'],
                ] as [$question, $answer])
                    <div class="py-5 grid md:grid-cols-3 gap-2 md:gap-6">
                        <dt class="font-semibold text-gallery-charcoal">{{ $question }}</dt>
                        <dd class="md:col-span-2 text-sm leading-relaxed text-gallery-muted">{{ $answer }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        {{-- 5. Closing CTA --}}
        <section class="border-y border-gallery-charcoal py-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div>
                <h2 class="font-sans font-semibold text-3xl sm:text-4xl tracking-tight text-gallery-charcoal">Ready to sell your art?</h2>
                <p class="text-sm text-gallery-muted mt-1">It takes a few minutes to apply. No fees, no stock, no upfront cost.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 self-start md:self-auto">
                @if($isArtist)
                    <a href="{{ route('designs.index') }}" class="btn-solid">Go to your designs <span aria-hidden="true">&rarr;</span></a>
                @else
                    <a href="{{ route('artist-applications.create') }}" class="btn-solid">Apply to sell <span aria-hidden="true">&rarr;</span></a>
                @endif
                <x-whatsapp-button message="Hi Quirka, I'm an artist interested in selling on Quirka." />
            </div>
        </section>
    </div>
</div>
