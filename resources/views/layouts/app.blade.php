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
        </div>
    </body>
</html>
