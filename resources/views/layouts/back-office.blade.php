@php
    $user = auth()->user();
    $menu = \App\Support\BackOfficeMenu::for($user);
    $areaTitle = \App\Support\BackOfficeMenu::title($user);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.site-head')
    </head>
    <body class="font-sans antialiased bg-gallery-canvas text-gallery-charcoal selection:bg-gallery-accent/15 selection:text-gallery-accent min-h-screen">
        <div
            x-data="{ sidebarOpen: false }"
            x-on:keydown.escape.window="sidebarOpen = false"
            class="min-h-screen lg:flex"
        >
            {{-- Mobile top bar --}}
            <header class="lg:hidden sticky top-0 z-30 flex items-center justify-between gap-3 h-14 px-4 bg-gallery-ivory border-b border-gallery-charcoal">
                <button
                    type="button"
                    x-on:click="sidebarOpen = true"
                    x-bind:aria-expanded="sidebarOpen"
                    aria-controls="back-office-sidebar"
                    aria-label="Open navigation"
                    class="inline-flex items-center justify-center p-2 -ms-2 text-gallery-charcoal hover:bg-gallery-cream transition-colors"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <span class="flex items-baseline gap-2 min-w-0">
                    <x-wordmark class="text-xl" />
                    <span class="text-[11px] font-medium uppercase tracking-wider text-gallery-muted truncate">{{ $areaTitle }}</span>
                </span>
                <x-theme-toggle class="-me-2" />
            </header>

            {{-- Mobile backdrop --}}
            <div
                x-cloak
                x-show="sidebarOpen"
                x-transition.opacity
                x-on:click="sidebarOpen = false"
                class="fixed inset-0 z-40 bg-black/40 lg:hidden"
                aria-hidden="true"
            ></div>

            {{-- Sidebar: off-canvas drawer below lg, sticky column from lg up --}}
            <aside
                id="back-office-sidebar"
                x-bind:class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                class="fixed inset-y-0 left-0 z-50 w-64 shrink-0 -translate-x-full transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 lg:transition-none flex flex-col bg-gallery-ivory border-r border-gallery-charcoal"
                aria-label="{{ $areaTitle }}"
            >
                <div class="flex items-center justify-between gap-3 h-16 px-5 border-b border-gallery-border shrink-0">
                    <a href="{{ \App\Support\BackOfficeMenu::homeUrl($user) ?? route('shop.index') }}" class="flex items-baseline gap-2 min-w-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-muted">
                        <x-wordmark class="text-2xl" />
                        <span class="text-[11px] font-medium uppercase tracking-wider text-gallery-muted truncate">{{ $areaTitle }}</span>
                    </a>
                    <button
                        type="button"
                        x-on:click="sidebarOpen = false"
                        aria-label="Close navigation"
                        class="lg:hidden inline-flex items-center justify-center p-2 -me-2 text-gallery-charcoal hover:bg-gallery-cream transition-colors"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                    @foreach($menu as $group)
                        <div>
                            <p class="px-3 mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-gallery-muted">{{ __($group['heading']) }}</p>
                            <ul class="space-y-0.5">
                                @foreach($group['items'] as $item)
                                    <li>
                                        <a
                                            href="{{ $item['url'] }}"
                                            @if($item['active']) aria-current="page" @endif
                                            class="group flex items-center gap-3 px-3 py-2 text-sm border-l-2 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-muted {{ $item['active'] ? 'border-gallery-signal bg-gallery-surface font-medium text-gallery-charcoal' : 'border-transparent text-gallery-charcoal/80 hover:bg-gallery-cream hover:text-gallery-charcoal' }}"
                                        >
                                            <svg class="w-[18px] h-[18px] shrink-0 {{ $item['active'] ? 'text-gallery-charcoal' : 'text-gallery-muted group-hover:text-gallery-charcoal' }}" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ \App\Support\BackOfficeMenu::ICONS[$item['icon']] }}" />
                                            </svg>
                                            <span class="flex-1 truncate">{{ __($item['label']) }}</span>
                                            @if($item['decision_pending'])
                                                <span class="w-2 h-2 shrink-0 rounded-full bg-red-600" title="{{ __('Production decisions missing') }}"><span class="sr-only">{{ __('Production decisions missing') }}</span></span>
                                            @endif
                                            @if($item['badge_key'])
                                                <span
                                                    x-data="{ count: {{ $item['badge'] }} }"
                                                    x-on:back-office-badge.window="if ($event.detail.key === '{{ $item['badge_key'] }}') count = $event.detail.count"
                                                    x-show="count > 0"
                                                    @if($item['badge'] === 0) x-cloak @endif
                                                    class="min-w-[1.25rem] px-1.5 py-0.5 rounded-full bg-gallery-accent text-white text-[11px] font-semibold leading-none text-center tabular-nums"
                                                >
                                                    <span x-text="count > 99 ? '99+' : count">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                                                    <span class="sr-only">{{ __('waiting') }}</span>
                                                </span>
                                            @endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </nav>

                <div class="shrink-0 border-t border-gallery-border px-3 py-3 space-y-1">
                    <a href="{{ route('shop.index') }}" class="flex items-center gap-3 px-3 py-2 text-sm text-gallery-charcoal/80 hover:bg-gallery-cream hover:text-gallery-charcoal transition-colors">
                        <svg class="w-[18px] h-[18px] shrink-0 text-gallery-muted" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                        </svg>
                        {{ __('View shop') }}
                    </a>

                    <div x-data="{ open: false }" class="relative">
                        <button
                            type="button"
                            x-on:click="open = ! open"
                            x-bind:aria-expanded="open"
                            class="w-full flex items-center gap-3 px-3 py-2 text-left hover:bg-gallery-cream transition-colors"
                        >
                            @if($user->hasProfilePhoto())
                                <img src="{{ $user->profilePhotoUrl() }}" alt="" class="h-8 w-8 shrink-0 rounded-full object-cover" data-test="sidebar-avatar">
                            @else
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gallery-charcoal text-gallery-ivory text-xs font-semibold" aria-hidden="true">
                                    {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->take(2)->map(fn ($part) => \Illuminate\Support\Str::substr($part, 0, 1))->implode('') }}
                                </span>
                            @endif
                            <span class="flex-1 min-w-0">
                                <span class="block text-sm font-medium truncate">{{ $user->name }}</span>
                                <span class="block text-xs text-gallery-muted truncate">{{ $user->email }}</span>
                            </span>
                            <svg class="h-4 w-4 shrink-0 text-gallery-muted transition-transform" x-bind:class="open && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="m4.5 15.75 7.5-7.5 7.5 7.5" />
                            </svg>
                        </button>
                        <div
                            x-cloak
                            x-show="open"
                            x-transition.opacity
                            x-on:click.outside="open = false"
                            class="absolute bottom-full inset-x-0 mb-1 border border-gallery-border bg-gallery-surface shadow-lg py-1 text-sm"
                        >
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 hover:bg-gallery-cream">{{ __('Profile') }}</a>
                            @if($user->isArtist())
                                <a href="{{ $user->publicProfileUrl() }}" class="block px-4 py-2 hover:bg-gallery-cream" data-test="menu-public-profile">{{ __('My public profile') }}</a>
                            @endif
                            <div class="hidden lg:flex items-center justify-between px-4 py-1">
                                <span>{{ __('Theme') }}</span>
                                <x-theme-toggle class="-me-2" />
                            </div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-gallery-accent hover:bg-gallery-cream">{{ __('Log Out') }}</button>
                            </form>
                        </div>
                    </div>
                </div>
            </aside>

            <div class="flex-1 min-w-0 flex flex-col">
                @isset($header)
                    <header class="bg-gallery-surface border-b border-gallery-border">
                        <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <main class="flex-1">
                    {{ $slot }}
                </main>
            </div>

            @include('partials.flash-toast')
        </div>
        @livewireScriptConfig
    </body>
</html>
