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
    /** On the landing page the current link follows the open section (storefrontNav in app.js). */
    $navSections = $onLandingPage ? array_column($storefrontLinks, 'section') : [];
    $focusRing = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-charcoal';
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
    class="sticky top-0 z-40 bg-gallery-ivory border-b border-gallery-charcoal transition-colors">
    <!-- Primary Navigation Menu -->
    <div class="max-w-[1520px] mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center lg:grid lg:grid-cols-[1fr_auto_1fr] h-16 gap-6">
            <!-- Logo -->
            <div class="flex items-center min-w-0">
                <a href="{{ route('shop.index') }}" class="shrink-0 flex items-center py-2.5 {{ $focusRing }}" aria-label="Quirka Home">
                    <x-wordmark class="text-2xl" />
                </a>
            </div>

            <!-- Navigation Links -->
            <div class="nav-pill hidden lg:flex items-center justify-center">
                @foreach($storefrontLinks as $link)
                    <a href="{{ route('shop.index') }}#{{ $link['section'] }}" @if($link['active']) aria-current="{{ $onLandingPage ? 'location' : 'page' }}" @endif
                       @if($onLandingPage) x-on:click="openSection('{{ $link['section'] }}')" x-bind:aria-current="current === '{{ $link['section'] }}' ? 'location' : false" @endif
                       class="nav-pill-link {{ $focusRing }}">
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </div>

            <!-- Right Side Action Cluster (Sell + Theme + Account + Cart + Menu) -->
            <div class="flex items-center justify-end gap-1 lg:gap-3 shrink-0">
                @if($canSell)
                    <a href="{{ route('artists.join') }}" class="hidden lg:inline-flex nav-pill-link {{ $focusRing }}">
                        {{ __('Sell your designs') }}
                    </a>
                @endif

                <x-theme-toggle class="h-11 w-11" />

                <div class="hidden lg:block">
                    @auth
                        {{-- User Profile Dropdown --}}
                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button type="button" x-bind:aria-expanded="open" class="inline-flex items-center px-3 py-2 border border-gallery-border text-xs font-medium text-gallery-charcoal bg-gallery-surface hover:border-gallery-charcoal {{ $focusRing }} transition-colors">
                                    <span>{{ auth()->user()->name }}</span>
                                    <svg class="ms-1.5 h-3.5 w-3.5 fill-current text-gallery-muted" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <x-dropdown-link :href="route('my-orders.index')" class="text-xs text-gallery-charcoal hover:bg-gallery-cream/60">
                                    {{ __('My Orders') }}
                                </x-dropdown-link>
                                <x-dropdown-link :href="route('profile.edit')" class="text-xs text-gallery-charcoal hover:bg-gallery-cream/60">
                                    {{ __('Profile') }}
                                </x-dropdown-link>
                                @if(auth()->user()->isArtist())
                                    <x-dropdown-link :href="auth()->user()->publicProfileUrl()" class="text-xs text-gallery-charcoal hover:bg-gallery-cream/60" data-test="menu-public-profile">
                                        {{ __('My public profile') }}
                                    </x-dropdown-link>
                                @endif
                                @if($canSell)
                                    <x-dropdown-link :href="route('artist-applications.create')" class="text-xs text-gallery-charcoal hover:bg-gallery-cream/60">
                                        {{ __('Become an Artist') }}
                                    </x-dropdown-link>
                                @endif
                                @if($workspaceUrl)
                                    <x-dropdown-link :href="$workspaceUrl" class="text-xs text-gallery-charcoal hover:bg-gallery-cream/60">
                                        {{ __($workspaceTitle) }}
                                    </x-dropdown-link>
                                @endif
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();" class="text-xs text-gallery-accent hover:bg-gallery-cream/60">
                                        {{ __('Log Out') }}
                                    </x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    @else
                        <a href="{{ route('login') }}" class="btn-solid !px-4 !py-2 !text-xs whitespace-nowrap {{ $focusRing }} focus-visible:ring-offset-2 focus-visible:ring-offset-gallery-ivory">
                            {{ __('Sign In') }}
                        </a>
                    @endauth
                </div>

                {{-- Cart Button --}}
                <div
                    x-data="{ count: {{ $cartCount }} }"
                    x-on:cart-updated.window="if ($event.detail && typeof $event.detail.cartCount !== 'undefined') count = $event.detail.cartCount"
                >
                    <a href="{{ route('cart.index') }}" class="relative inline-flex h-11 w-11 items-center justify-center text-gallery-charcoal hover:text-gallery-accent {{ $focusRing }} transition-colors" aria-label="Cart" x-bind:aria-label="count > 0 ? `Cart, ${count} ${count === 1 ? 'item' : 'items'}` : 'Cart'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        <template x-if="count > 0">
                            <span x-text="count" class="absolute top-1.5 right-1.5 bg-gallery-accent text-white text-[10px] font-bold rounded-full h-4 w-4 flex items-center justify-center">{{ $cartCount }}</span>
                        </template>
                    </a>
                </div>

                <!-- Hamburger button -->
                <button type="button" x-on:click="open = ! open" class="lg:hidden inline-flex h-11 w-11 items-center justify-center text-gallery-charcoal hover:bg-gallery-cream {{ $focusRing }} transition-colors" aria-label="Menu" aria-controls="mobile-menu" aria-expanded="false" x-bind:aria-expanded="open">
                    <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Navigation Drawer -->
    <div id="mobile-menu" :class="{'block': open, 'hidden': ! open}" class="hidden lg:hidden max-h-[calc(100dvh-4rem)] overflow-y-auto bg-gallery-ivory border-b border-gallery-border">
        <div class="pt-3 pb-4 px-4 sm:px-6 space-y-1">
            @foreach($storefrontLinks as $link)
                <a href="{{ route('shop.index') }}#{{ $link['section'] }}" @if($link['active']) aria-current="{{ $onLandingPage ? 'location' : 'page' }}" @endif
                   x-on:click="open = false; openSection('{{ $link['section'] }}')"
                   @if($onLandingPage) x-bind:aria-current="current === '{{ $link['section'] }}' ? 'location' : false" @endif
                   class="nav-drawer-link block py-3 text-sm font-medium text-gallery-charcoal hover:text-gallery-accent">
                    {{ $link['label'] }}
                </a>
            @endforeach

            @if($canSell)
                <a href="{{ route('artists.join') }}" class="block py-3 text-sm font-medium text-gallery-charcoal hover:text-gallery-accent">
                    {{ __('Sell your designs') }}
                </a>
            @endif
        </div>

        @auth
            <div class="pt-4 pb-4 border-t border-gallery-border px-4 sm:px-6 space-y-2">
                <div class="text-sm font-medium text-gallery-charcoal">{{ auth()->user()->name }}</div>
                <div class="text-xs text-gallery-muted">{{ auth()->user()->email }}</div>
                <div class="mt-3">
                    <a href="{{ route('my-orders.index') }}" @if(request()->routeIs('my-orders.*')) aria-current="page" @endif class="block text-sm font-medium text-gallery-charcoal hover:text-gallery-accent py-3">{{ __('My Orders') }}</a>
                    @if($workspaceUrl)
                        <a href="{{ $workspaceUrl }}" class="block text-sm font-medium text-gallery-charcoal hover:text-gallery-accent py-3">{{ __($workspaceTitle) }}</a>
                    @endif
                    <a href="{{ route('profile.edit') }}" class="block text-sm font-medium text-gallery-charcoal hover:text-gallery-accent py-3">{{ __('Profile') }}</a>
                    @if(auth()->user()->isArtist())
                        <a href="{{ auth()->user()->publicProfileUrl() }}" class="block text-sm font-medium text-gallery-charcoal hover:text-gallery-accent py-3">{{ __('My public profile') }}</a>
                    @endif
                    @if($canSell)
                        <a href="{{ route('artist-applications.create') }}" class="block text-sm font-medium text-gallery-charcoal hover:text-gallery-accent py-3">{{ __('Become an Artist') }}</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="block text-sm font-medium text-gallery-accent py-3">
                            {{ __('Log Out') }}
                        </button>
                    </form>
                </div>
            </div>
        @else
            <div class="py-4 border-t border-gallery-border px-4 sm:px-6">
                <a href="{{ route('login') }}" class="btn-solid w-full !py-3.5 !text-xs">{{ __('Sign In') }}</a>
            </div>
        @endauth
    </div>
</nav>
