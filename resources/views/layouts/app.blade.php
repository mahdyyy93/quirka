<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Quirka — Contemporary Art & Editions') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600|playfair-display:400,500,600,700&display=swap" rel="stylesheet" />

        @include('partials.theme-init')

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gallery-canvas text-gallery-charcoal selection:bg-gallery-accent/15 selection:text-gallery-accent min-h-screen">
        <!-- Subtle Pressed-Flower Botanical Background Layer with Wall Paint Texture -->
        <div class="fixed inset-0 pointer-events-none z-0 overflow-hidden bg-wall-speckle" aria-hidden="true">
            <div class="w-full h-full bg-botanical-layer"
                 style="background-image: url('{{ asset('images/pressed-flowers-bg.svg') }}?v={{ filemtime(public_path('images/pressed-flowers-bg.svg')) }}');">
            </div>
        </div>

        <div class="min-h-screen bg-transparent flex flex-col justify-between relative z-10">
            @include('layouts.navigation')

            @isset($header)
                <header class="bg-white border-b border-gallery-border">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main class="flex-grow">
                {{ $slot }}
            </main>

            @include('partials.footer')
            @include('partials.cart-drawer')

            @if(session('cart_merged'))
                <div
                    x-data="{ visible: true }"
                    x-init="setTimeout(() => visible = false, 6000)"
                    x-show="visible"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 translate-y-2"
                    role="status"
                    aria-live="polite"
                    class="fixed bottom-5 right-5 left-5 sm:left-auto sm:max-w-sm z-50 rounded-md border border-gallery-border bg-white px-4 py-3 shadow-lg flex items-start gap-3"
                >
                    <svg class="w-5 h-5 text-gallery-accent shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <div class="flex-1 text-xs leading-relaxed text-gallery-charcoal">
                        <p class="font-semibold text-gallery-charcoal">Cart Merged</p>
                        <p class="text-gallery-muted mt-0.5">{{ session('cart_merged') }}</p>
                    </div>
                    <button
                        type="button"
                        @click="visible = false"
                        aria-label="Dismiss notification"
                        class="text-gallery-muted hover:text-gallery-charcoal transition-colors"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            @endif
        </div>
    </body>
</html>
