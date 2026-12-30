@php
    $canSell = ! auth()->check() || (! auth()->user()->isArtist() && ! auth()->user()->hasRole('admin'));
    $workspaceUrl = auth()->check() ? \App\Support\BackOfficeMenu::homeUrl(auth()->user()) : null;
    $workspaceTitle = $workspaceUrl ? \App\Support\BackOfficeMenu::title(auth()->user()) : null;

    /** Storefront links, shared by the desktop bar and the mobile drawer. */
    $onLandingPage = request()->routeIs('shop.index');
    $storefrontLinks = [
        ['label' => __('Designs'), 'section' => 'collection-grid', 'active' => request()->routeIs('shop.index', 'shop.design', 'shop.listing')],
        ['label' => __('Products'), 'section' => 'shop-by-product', 'active' => false],
        ['label' => __('Artists'), 'section' => 'explore-artists', 'active' => request()->routeIs('shop.artist')],
    ];
    $productLinks = \App\Models\CatalogProduct::inStorefront()->orderBy('name')->get();
    $selectedProduct = $productLinks->firstWhere('id', request()->integer('product'));
    $searchTerm = is_string(request()->query('q')) ? request()->query('q') : '';
    /** On the landing page the current link follows the open section (storefrontNav in app.js). */
    $navSections = $onLandingPage ? array_column($storefrontLinks, 'section') : [];
    $focusRing = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-brand';
    $barLink = 'inline-flex items-center rounded-full px-3 py-2 text-sm font-bold text-gallery-charcoal hover:bg-gallery-cream whitespace-nowrap transition-colors '.$focusRing;
    $drawerLink = 'flex items-center gap-4 border-b border-gallery-border px-5 py-3.5 text-[15px] text-gallery-charcoal hover:bg-gallery-cream transition-colors '.$focusRing;
    $helpLinks = [
        [__('Delivery'), route('legal.shipping')],
        [__('Returns'), route('legal.returns')],
        [__('Contact us'), route('contact')],
    ];
    $cartCount = \App\Services\Cart::count();
@endphp
<nav
    x-data="storefrontNav({{ Js::from($navSections) }})"
    x-on:keydown.escape.window="open = false"
    @if($onLandingPage)
        x-on:scroll.window.passive.throttle.50ms="track()"
        x-on:hashchange.window="openFromHash()"
        x-on:wheel.window.passive="unpin()"
        x-on:touchmove.window.passive="unpin()"
        x-on:pointerdown.window="unpin()"
        x-on:keydown.window="unpin()"
    @endif
    class="sticky top-0 z-40 bg-gallery-ivory border-b border-gallery-border">
    <div class="page-wrap flex flex-wrap items-center gap-x-2 py-2.5 lg:flex-nowrap lg:gap-x-4">
        <button type="button" x-ref="menuButton" x-on:click="open = true" class="-ms-2 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-gallery-charcoal hover:bg-gallery-cream {{ $focusRing }} transition-colors" aria-label="Menu" aria-controls="site-menu" aria-expanded="false" x-bind:aria-expanded="open">
            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
        </button>

        <a href="{{ route('shop.index') }}" class="shrink-0 rounded py-2 {{ $focusRing }}" aria-label="Quirka Home">
            <x-wordmark class="text-[1.75rem]" />
        </a>

        {{-- Search: wraps to its own row below lg --}}
        <form method="GET" action="{{ route('shop.index') }}" role="search" class="order-last mt-2 flex w-full items-center rounded-full border-2 border-gallery-brand bg-gallery-cream focus-within:ring-2 focus-within:ring-gallery-brand/30 lg:order-none lg:mt-0 lg:w-auto lg:min-w-0 lg:flex-1">
            @if($selectedProduct)
                <input type="hidden" name="product" value="{{ $selectedProduct->id }}">
                <span class="ms-1.5 inline-flex shrink-0 items-center gap-1.5 rounded-full bg-gallery-brand py-1.5 pe-1.5 ps-3 text-xs font-bold text-white">
                    {{ $selectedProduct->name }}
                    <a href="{{ route('shop.index', array_filter(['q' => $searchTerm])) }}#collection-grid" class="rounded-full p-0.5 hover:bg-white/20" aria-label="Search all products">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="2.5" d="M6 18 18 6M6 6l12 12" /></svg>
                    </a>
                </span>
            @endif
            <input type="search" name="q" value="{{ $searchTerm }}" maxlength="100" placeholder="Search designs, artists or products" aria-label="Search designs, artists or products" class="min-w-0 flex-1 border-0 bg-transparent px-4 py-2.5 text-sm text-gallery-charcoal placeholder:text-gallery-muted focus:ring-0">
            <button type="submit" class="m-0.5 inline-flex h-9 w-12 shrink-0 items-center justify-center rounded-full bg-gallery-accent text-white hover:bg-gallery-accent-hover {{ $focusRing }} transition-colors" aria-label="Search">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="2.25" d="m20 20-4.500-4.500M17.500 11a6.500 6.500 0 1 1-13 0 6.500 6.500 0 0 1 13 0Z" /></svg>
            </button>
        </form>

        <div class="ms-auto flex shrink-0 items-center gap-0.5 lg:ms-0">
            @if($canSell)
                <a href="{{ route('artists.join') }}" @if(request()->routeIs('artists.join')) aria-current="page" @endif class="hidden lg:inline-flex {{ $barLink }}">{{ __('Sell your designs') }}</a>
            @endif

                <div class="hidden lg:block">
                    @auth
                        {{-- User Profile Dropdown --}}
                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button type="button" x-bind:aria-expanded="open" class="inline-flex items-center rounded-full px-3 py-2 text-sm font-bold text-gallery-charcoal hover:bg-gallery-cream {{ $focusRing }} transition-colors">
                                    <span>{{ auth()->user()->name }}</span>
                                    <svg class="ms-1.5 h-3.5 w-3.5 fill-current text-gallery-muted" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <x-dropdown-link :href="route('my-orders.index')" class="text-sm text-gallery-charcoal hover:bg-gallery-cream">
                                    {{ __('My Orders') }}
                                </x-dropdown-link>
                                <x-dropdown-link :href="route('profile.edit')" class="text-sm text-gallery-charcoal hover:bg-gallery-cream">
                                    {{ __('Profile') }}
                                </x-dropdown-link>
                                @if(auth()->user()->isArtist())
                                    <x-dropdown-link :href="auth()->user()->publicProfileUrl()" class="text-sm text-gallery-charcoal hover:bg-gallery-cream" data-test="menu-public-profile">
                                        {{ __('My public profile') }}
                                    </x-dropdown-link>
                                @endif
                                @if($canSell)
                                    <x-dropdown-link :href="route('artist-applications.create')" class="text-sm text-gallery-charcoal hover:bg-gallery-cream">
                                        {{ __('Become an Artist') }}
                                    </x-dropdown-link>
                                @endif
                                @if($workspaceUrl)
                                    <x-dropdown-link :href="$workspaceUrl" class="text-sm text-gallery-charcoal hover:bg-gallery-cream">
                                        {{ __($workspaceTitle) }}
                                    </x-dropdown-link>
                                @endif
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();" class="text-sm text-gallery-accent hover:bg-gallery-cream">
                                        {{ __('Log Out') }}
                                    </x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    @else
                        <div class="flex items-center gap-1">
                            <a href="{{ route('login') }}" class="{{ $barLink }}">{{ __('Sign In') }}</a>
                            <a href="{{ route('register') }}" class="{{ $barLink }}">{{ __('Sign Up') }}</a>
                        </div>
                    @endauth
                </div>

                <x-theme-toggle class="h-11 w-11" />

                {{-- Cart Button --}}
                <div
                    x-data="{ count: {{ $cartCount }} }"
                    x-on:cart-updated.window="if ($event.detail && typeof $event.detail.cartCount !== 'undefined') count = $event.detail.cartCount"
                >
                    <a href="{{ route('cart.index') }}" class="relative inline-flex h-11 w-11 items-center justify-center rounded-full text-gallery-charcoal hover:bg-gallery-cream {{ $focusRing }} transition-colors" aria-label="Cart" x-bind:aria-label="count > 0 ? `Cart, ${count} ${count === 1 ? 'item' : 'items'}` : 'Cart'">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        <template x-if="count > 0">
                            <span x-text="count" class="absolute top-1.5 right-1.5 bg-gallery-accent text-white text-[10px] font-bold rounded-full h-4 w-4 flex items-center justify-center">{{ $cartCount }}</span>
                        </template>
                    </a>
                </div>

        </div>
    </div>

    {{-- Slide-out menu. Teleported so the sticky bar does not clip it. --}}
    <template x-teleport="body">
        <div x-show="open" x-cloak class="relative z-50">
            <div x-show="open" x-transition.opacity x-on:click="open = false" class="fixed inset-0 bg-black/40" aria-hidden="true"></div>
            <div id="site-menu" x-show="open" x-trap.noscroll="open" role="dialog" aria-modal="true" aria-label="Menu"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
                 x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
                 class="fixed inset-y-0 left-0 flex w-80 max-w-[85vw] flex-col overflow-y-auto bg-gallery-surface shadow-2xl">
                <div class="flex items-start justify-between gap-3 bg-gallery-lilac px-5 py-4 text-gallery-charcoal">
                    @auth
                        <div class="min-w-0">
                            <p class="truncate font-bold">{{ auth()->user()->name }}</p>
                            <p class="truncate text-sm text-gallery-muted">{{ auth()->user()->email }}</p>
                        </div>
                    @else
                        <div>
                            <p>Hi there!</p>
                            <p><a href="{{ route('login') }}" class="font-bold hover:underline">{{ __('Sign In') }}</a> or <a href="{{ route('register') }}" class="font-bold hover:underline">{{ __('Sign Up') }}</a></p>
                        </div>
                    @endauth
                    <button type="button" x-on:click="open = false" class="-me-2 rounded-full p-2 hover:bg-gallery-surface {{ $focusRing }}" aria-label="Close menu">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                @if($canSell)
                    <a href="{{ route('artists.join') }}" @if(request()->routeIs('artists.join')) aria-current="page" @endif
                       class="flex items-center justify-between gap-3 bg-gallery-brand px-5 py-4 font-bold text-white hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-white">
                        {{ __('Sell your designs') }}
                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m9 5 7 7-7 7" /></svg>
                    </a>
                @endif

                @foreach($storefrontLinks as $link)
                    <a href="{{ route('shop.index') }}#{{ $link['section'] }}" @if($link['active']) aria-current="{{ $onLandingPage ? 'location' : 'page' }}" @endif
                       x-on:click="open = false; openSection('{{ $link['section'] }}')"
                       @if($onLandingPage) x-bind:aria-current="current === '{{ $link['section'] }}' ? 'location' : false" @endif
                       class="nav-drawer-link {{ $drawerLink }} font-medium">{{ $link['label'] }}</a>
                @endforeach

                @foreach($productLinks as $product)
                    <a href="{{ route('shop.index', ['product' => $product->id]) }}#collection-grid" x-on:click="open = false" class="{{ $drawerLink }}">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-gallery-cream"><x-product-icon :name="$product->name" /></span>
                        <span class="flex-1">{{ $product->name }}</span>
                        <svg class="h-4 w-4 text-gallery-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="m9 5 7 7-7 7" /></svg>
                    </a>
                @endforeach

                @auth
                    <a href="{{ route('my-orders.index') }}" @if(request()->routeIs('my-orders.*')) aria-current="page" @endif class="nav-drawer-link {{ $drawerLink }}">{{ __('My Orders') }}</a>
                    @if($workspaceUrl)
                        <a href="{{ $workspaceUrl }}" class="{{ $drawerLink }}">{{ __($workspaceTitle) }}</a>
                    @endif
                    <a href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif class="nav-drawer-link {{ $drawerLink }}">{{ __('Profile') }}</a>
                    @if(auth()->user()->isArtist())
                        <a href="{{ auth()->user()->publicProfileUrl() }}" class="{{ $drawerLink }}">{{ __('My public profile') }}</a>
                    @endif
                @endauth

                <div class="space-y-4 px-5 py-6 text-sm text-gallery-charcoal">
                    @foreach($helpLinks as [$label, $url])
                        <a href="{{ $url }}" class="block hover:underline">{{ $label }}</a>
                    @endforeach
                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="font-bold text-gallery-accent hover:underline">{{ __('Log Out') }}</button>
                        </form>
                    @endauth
                </div>
            </div>
        </div>
    </template>
</nav>

{{-- Product shortcuts, below the sticky bar --}}
@if($productLinks->isNotEmpty() && request()->routeIs('shop.*'))
    <div class="border-b border-gallery-border bg-gallery-ivory">
        <ul class="page-wrap flex items-stretch gap-2 overflow-x-auto py-2.5" style="scrollbar-width: none" aria-label="Shop by product">
            <li class="shrink-0">
                <a href="{{ route('shop.index') }}#collection-grid" class="flex h-full items-center rounded-lg border border-gallery-border px-5 text-center text-xs font-bold leading-tight text-gallery-charcoal hover:border-gallery-charcoal {{ $focusRing }}">All<br>designs</a>
            </li>
            @foreach($productLinks as $product)
                <li class="shrink-0">
                    <a href="{{ route('shop.index', ['product' => $product->id]) }}#collection-grid" @if($selectedProduct?->is($product)) aria-current="true" @endif
                       class="flex min-w-[5.5rem] flex-col items-center gap-1 rounded-lg px-3 py-2 text-xs font-medium text-gallery-charcoal hover:bg-gallery-cream aria-[current]:bg-gallery-lilac aria-[current]:font-bold {{ $focusRing }}">
                        <x-product-icon :name="$product->name" class="h-7 w-7" />
                        {{ $product->name }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
