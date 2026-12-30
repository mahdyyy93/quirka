<footer class="border-t border-gallery-rule bg-gallery-ivory pb-8 pt-12 text-gallery-charcoal">
    <div class="page-wrap">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-10 pb-12 border-b border-gallery-rule">
            {{-- Brand Column --}}
            <div class="md:col-span-7 space-y-4">
                <x-wordmark class="block text-[clamp(4rem,11vw,9rem)]" />
                <p class="text-sm text-gallery-muted leading-relaxed max-w-sm">
                    Original art by independent artists, printed to order and delivered across Egypt.
                </p>
            </div>

            {{-- Navigation Columns --}}
            <div class="md:col-span-2 space-y-3">
                <h4 class="text-base font-bold text-gallery-charcoal">Shop</h4>
                <ul class="space-y-2.5 text-sm text-gallery-muted">
                    <li><a href="{{ route('shop.index') }}" class="hover:text-gallery-charcoal transition-colors">All designs</a></li>
                    @auth
                        <li><a href="{{ route('my-orders.index') }}" class="hover:text-gallery-charcoal transition-colors">My Orders</a></li>
                    @endauth
                    <li><a href="{{ route('cart.index') }}" class="hover:text-gallery-charcoal transition-colors">Cart</a></li>
                    @if(! auth()->check() || (! auth()->user()->isArtist() && ! auth()->user()->hasRole('admin')))
                        <li><a href="{{ route('artists.join') }}" class="hover:text-gallery-charcoal transition-colors">Sell your designs</a></li>
                    @endif
                </ul>
            </div>

            <div class="md:col-span-3 space-y-3">
                <h4 class="text-base font-bold text-gallery-charcoal">Help</h4>
                <ul class="space-y-2.5 text-sm text-gallery-muted">
                    <li><a href="{{ route('contact') }}" class="hover:text-gallery-charcoal transition-colors">Contact us</a></li>
                    <li><a href="{{ route('legal.shipping') }}" class="hover:text-gallery-charcoal transition-colors">Shipping &amp; Packaging</a></li>
                    <li><a href="{{ route('legal.returns') }}" class="hover:text-gallery-charcoal transition-colors">Returns &amp; Replacement</a></li>
                    <li><a href="{{ route('legal.terms') }}" class="hover:text-gallery-charcoal transition-colors">Terms of Service</a></li>
                    <li><a href="{{ route('legal.privacy') }}" class="hover:text-gallery-charcoal transition-colors">Privacy Policy</a></li>
                </ul>
            </div>
        </div>

        {{-- Bottom Copyright Bar --}}
        <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-gallery-muted">
            <div>
                &copy; {{ date('Y') }} Quirka. Works copyrighted by their respective artists.
            </div>
            <div class="text-xs font-medium text-gallery-muted">
                Made to order in Egypt
            </div>
        </div>
    </div>
</footer>
