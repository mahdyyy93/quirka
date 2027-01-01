<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $attributes->get('heading') ? $attributes->get('heading').' · ' : '' }}{{ config('app.name', 'Quirka') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter-tight:400,500,600&display=swap" rel="stylesheet" />

        @include('partials.theme-init')

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gallery-lilac text-gallery-charcoal selection:bg-gallery-accent/30 min-h-screen">

        <div class="relative z-10 min-h-screen flex flex-col items-center justify-center px-4 py-10">
            <x-theme-toggle class="absolute top-4 right-4" />

            <a href="/" class="mb-8 focus:outline-none" aria-label="Quirka Home">
                <x-wordmark class="text-5xl" />
            </a>

            <div class="w-full sm:max-w-md bg-gallery-surface border border-gallery-rule px-7 py-8 sm:px-9">
                @if ($attributes->get('heading'))
                    <div class="mb-7">
                        <h1 class="text-4xl font-bold leading-none tracking-tight text-gallery-charcoal">{{ $attributes->get('heading') }}</h1>
                        @if ($attributes->get('subheading'))
                            <p class="mt-3 text-sm text-gallery-muted">{{ $attributes->get('subheading') }}</p>
                        @endif
                    </div>
                @endif

                {{ $slot }}
            </div>

            <p class="mt-8 text-xs text-gallery-muted">&copy; {{ date('Y') }} Quirka · Original art, printed to order</p>
        </div>
        @livewireScriptConfig
    </body>
</html>
