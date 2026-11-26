<nav x-data="{ open: false }" class="sticky top-0 z-40 bg-gallery-ivory border-b border-gallery-border transition-colors">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-20">
            <div class="flex items-center gap-6 lg:gap-8 min-w-0">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('shop.index') }}" class="flex items-center gap-3 focus:outline-none" aria-label="Quirka Home">
                        <x-wordmark class="text-3xl" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="nav-pill hidden sm:flex sm:items-center">
                    <a href="{{ route('shop.index') }}"
                       {{ request()->routeIs('shop.index') ? 'aria-current=page' : '' }} class="nav-pill-link">
                        {{ __('Gallery') }}
                    </a>

                    @auth
                        <a href="{{ route('my-orders.index') }}"
                           {{ request()->routeIs('my-orders.*') ? 'aria-current=page' : '' }} class="nav-pill-link">
                            {{ __('My Orders') }}
                        </a>
                    @endauth

                    @can('products.view')
                        <a href="{{ route('products.index') }}"
                           {{ request()->routeIs('products.*') ? 'aria-current=page' : '' }} class="nav-pill-link">
                            {{ __('Curate Art') }}
                        </a>
                    @endcan

                    @can('orders.view')
                        <a href="{{ route('orders.index') }}"
                           {{ request()->routeIs('orders.*') ? 'aria-current=page' : '' }} class="nav-pill-link">
                            {{ __('Orders') }}
                        </a>
                        <a href="{{ route('wallets.index') }}"
                           {{ request()->routeIs('wallets.*') ? 'aria-current=page' : '' }} class="nav-pill-link">
                            {{ __('Payouts & Wallets') }}
                        </a>
                    @endcan

                    @can('pricing-limits.index')
                        <a href="{{ route('pricing-limits.index') }}"
                           {{ request()->routeIs('pricing-limits.*') ? 'aria-current=page' : '' }} class="nav-pill-link">
                            {{ __('Pricing') }}
                        </a>
                    @endcan

                    @can('customers.view')
                        <a href="{{ route('customers.index') }}"
                           {{ request()->routeIs('customers.*') ? 'aria-current=page' : '' }} class="nav-pill-link">
                            {{ __('Clients') }}
                        </a>
                    @endcan

                    @can('roles.view')
                        <a href="{{ route('roles.index') }}"
                           {{ request()->routeIs('roles.*') ? 'aria-current=page' : '' }} class="nav-pill-link">
                            {{ __('Permissions') }}
                        </a>
                    @endcan

                    @can('artist-applications.index')
                        <a href="{{ route('artist-applications.index') }}"
                           {{ request()->routeIs('artist-applications.index') ? 'aria-current=page' : '' }} class="nav-pill-link">
                            {{ __('Artist Applications') }}
                        </a>
                    @endcan
                </div>
            </div>

            <!-- Right Side Action Cluster (Sell + Cart + Auth) -->
            <div class="hidden sm:flex sm:items-center sm:gap-3 shrink-0 ms-6">
                @if(! auth()->check() || (! auth()->user()->isArtist() && ! auth()->user()->hasRole('admin')))
                    <a href="{{ route('artist-applications.create') }}"
                       class="inline-flex items-center px-3.5 py-2 rounded-md border border-gallery-accent/40 bg-white hover:bg-gallery-cream text-gallery-accent text-xs font-semibold transition-colors shadow-2xs whitespace-nowrap">
                        {{ __('Sell your designs') }}
                    </a>
                @endif
                {{-- Cart Button --}}
                @php $cartCount = \App\Services\Cart::count(); @endphp
                <div
                    x-data="{ count: {{ $cartCount }} }"
                    x-on:cart-updated.window="if ($event.detail && typeof $event.detail.cartCount !== 'undefined') count = $event.detail.cartCount"
                    class="relative"
                >
                    <a href="{{ route('cart.index') }}" class="group relative inline-flex items-center gap-2 px-3.5 py-2 rounded-md bg-gallery-cream/70 hover:bg-gallery-cream text-gallery-charcoal text-xs font-medium border border-gallery-border hover:border-gallery-muted/40 transition-colors">
                        <svg class="w-4 h-4 text-gallery-charcoal group-hover:text-gallery-accent transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                        <span>Cart</span>
                        <template x-if="count > 0">
                            <span x-text="count" class="bg-gallery-accent text-white text-[11px] font-semibold rounded-full min-w-[18px] h-[18px] px-1 flex items-center justify-center">
                                {{ $cartCount }}
                            </span>
                        </template>
                    </a>
                    @if(session('success') || session('error'))
                        <div x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 3000)" x-show="visible" x-transition class="absolute top-full right-0 z-50 mt-2 w-64 rounded-md border px-3.5 py-2.5 text-xs shadow-lg {{ session('success') ? 'border-gallery-border bg-white text-gallery-charcoal' : 'border-red-200 bg-red-50 text-red-800' }}">
                            {{ session('success') ?? session('error') }}
                        </div>
                    @endif
                </div>

                @auth
                    {{-- User Profile Dropdown --}}
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center px-3 py-2 border border-gallery-border rounded-md text-xs font-medium text-gallery-charcoal bg-white hover:bg-gallery-cream/50 hover:border-gallery-muted/40 focus:outline-none transition-colors">
                                <span>{{ auth()->user()->name }}</span>
                                <svg class="ms-1.5 h-3.5 w-3.5 fill-current text-gallery-muted" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')" class="text-xs text-gallery-charcoal hover:bg-gallery-cream/60">
                                {{ __('Profile') }}
                            </x-dropdown-link>
                            @if(! auth()->user()->isArtist() && ! auth()->user()->hasRole('admin'))
                                <x-dropdown-link :href="route('artist-applications.create')" class="text-xs text-gallery-charcoal hover:bg-gallery-cream/60">
                                    {{ __('Become an Artist') }}
                                </x-dropdown-link>
                            @endif
                            @if(auth()->user()->isArtist() || auth()->user()->hasRole('admin'))
                                <x-dropdown-link :href="route('artist.wallet')" class="text-xs text-gallery-charcoal hover:bg-gallery-cream/60">
                                    {{ __('Artist Wallet') }}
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
                    {{-- Guest Auth Links --}}
                    <div class="flex items-center gap-3 text-xs font-medium">
                        <a href="{{ route('login') }}" class="bg-gallery-surface hover:bg-gallery-cream text-gallery-charcoal border border-gallery-border px-3.5 py-2 rounded-md transition-colors shadow-2xs">
                            Sign In
                        </a>
                        <a href="{{ route('register') }}" class="bg-gallery-accent hover:bg-gallery-accent-hover text-white px-4 py-2 rounded-md font-medium transition-colors shadow-sm">
                            Join Quirka
                        </a>
                    </div>
                @endauth
            </div>

            <!-- Mobile Hamburger button -->
            <div class="flex items-center sm:hidden gap-2">
                <div
                    x-data="{ count: {{ $cartCount }} }"
                    x-on:cart-updated.window="if ($event.detail && typeof $event.detail.cartCount !== 'undefined') count = $event.detail.cartCount"
                    class="relative"
                >
                    <a href="{{ route('cart.index') }}" class="relative inline-flex items-center p-2 text-gallery-charcoal" aria-label="Cart">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        <template x-if="count > 0">
                            <span x-text="count" class="absolute top-0.5 right-0.5 bg-gallery-accent text-white text-[10px] font-bold rounded-full h-4 w-4 flex items-center justify-center">
                                {{ $cartCount }}
                            </span>
                        </template>
                    </a>
                </div>
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gallery-charcoal hover:bg-gallery-cream focus:outline-none transition-colors" aria-label="Toggle navigation">
                    <svg class="h-5 w-5" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Navigation Drawer -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden bg-gallery-ivory border-b border-gallery-border">
        <div class="pt-3 pb-4 px-4 space-y-1">
            <a href="{{ route('shop.index') }}" class="block py-2 text-sm font-medium {{ request()->routeIs('shop.index') ? 'text-gallery-accent font-semibold' : 'text-gallery-charcoal' }}">
                {{ __('Gallery') }}
            </a>

            @auth
                <a href="{{ route('my-orders.index') }}" class="block py-2 text-sm font-medium {{ request()->routeIs('my-orders.*') ? 'text-gallery-accent font-semibold' : 'text-gallery-charcoal' }}">
                    {{ __('My Orders') }}
                </a>
            @endauth

            @can('products.view')
                <a href="{{ route('products.index') }}" class="block py-2 text-sm font-medium text-gallery-charcoal hover:text-gallery-accent">
                    {{ __('Curate Art') }}
                </a>
            @endcan

            @can('orders.view')
                <a href="{{ route('orders.index') }}" class="block py-2 text-sm font-medium text-gallery-charcoal hover:text-gallery-accent">
                    {{ __('Orders') }}
                </a>
                <a href="{{ route('wallets.index') }}" class="block py-2 text-sm font-medium text-gallery-charcoal hover:text-gallery-accent">
                    {{ __('Payouts & Wallets') }}
                </a>
            @endcan

            @can('pricing-limits.index')
                <a href="{{ route('pricing-limits.index') }}" class="block py-2 text-sm font-medium text-gallery-charcoal hover:text-gallery-accent">
                    {{ __('Pricing') }}
                </a>
            @endcan

            @can('customers.view')
                <a href="{{ route('customers.index') }}" class="block py-2 text-sm font-medium text-gallery-charcoal hover:text-gallery-accent">
                    {{ __('Clients') }}
                </a>
            @endcan

            @can('roles.view')
                <a href="{{ route('roles.index') }}" class="block py-2 text-sm font-medium text-gallery-charcoal hover:text-gallery-accent">
                    {{ __('Permissions') }}
                </a>
            @endcan

            @can('artist-applications.index')
                <a href="{{ route('artist-applications.index') }}" class="block py-2 text-sm font-medium text-gallery-charcoal hover:text-gallery-accent">
                    {{ __('Artist Applications') }}
                </a>
            @endcan

            @if(! auth()->check() || (! auth()->user()->isArtist() && ! auth()->user()->hasRole('admin')))
                <a href="{{ route('artist-applications.create') }}" class="block mt-2 py-2.5 px-3 rounded-md border border-gallery-accent/40 bg-white text-center text-xs font-semibold uppercase tracking-wider text-gallery-accent hover:bg-gallery-cream">
                    {{ __('Sell your designs') }}
                </a>
            @endif
        </div>

        @auth
            <div class="pt-4 pb-4 border-t border-gallery-border px-4 space-y-2">
                <div class="text-sm font-medium text-gallery-charcoal">{{ auth()->user()->name }}</div>
                <div class="text-xs text-gallery-muted">{{ auth()->user()->email }}</div>
                <div class="mt-3 space-y-1.5">
                    <a href="{{ route('profile.edit') }}" class="block text-xs font-medium text-gallery-charcoal hover:text-gallery-accent py-1">{{ __('Profile') }}</a>
                    @if(! auth()->user()->isArtist() && ! auth()->user()->hasRole('admin'))
                        <a href="{{ route('artist-applications.create') }}" class="block text-xs font-medium text-gallery-charcoal hover:text-gallery-accent py-1">{{ __('Become an Artist') }}</a>
                    @endif
                    @if(auth()->user()->isArtist() || auth()->user()->hasRole('admin'))
                        <a href="{{ route('artist.wallet') }}" class="block text-xs font-medium text-gallery-charcoal hover:text-gallery-accent py-1">{{ __('Artist Wallet') }}</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="block text-xs font-medium text-gallery-accent py-1">
                            {{ __('Log Out') }}
                        </button>
                    </form>
                </div>
            </div>
        @else
            <div class="pt-4 pb-4 border-t border-gallery-border px-4 flex items-center gap-3">
                <a href="{{ route('login') }}" class="block flex-1 text-center text-xs font-medium text-gallery-charcoal border border-gallery-border py-2 rounded-md hover:bg-gallery-cream">Sign In</a>
                <a href="{{ route('register') }}" class="block flex-1 text-center text-xs font-medium text-white bg-gallery-accent py-2 rounded-md hover:bg-gallery-accent-hover">Join Quirka</a>
            </div>
        @endauth
    </div>
</nav>
