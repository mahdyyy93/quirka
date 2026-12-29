<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>{{ isset($title) ? $title.' · '.config('app.name', 'Quirka') : config('app.name', 'Quirka — Contemporary Art & Editions') }}</title>

{{-- Link-sharing preview: pages push <x-share-meta> onto the "meta" stack; others get the site defaults. --}}
@php $pushedMeta = trim($__env->yieldPushContent('meta')); @endphp
@if ($pushedMeta !== '')
{!! $pushedMeta !!}
@else
<x-share-meta />
@endif

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

<!-- Fonts -->
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=inter-tight:400,500,600,700|instrument-serif:400,400i&display=swap" rel="stylesheet" />

@include('partials.theme-init')

<!-- Scripts -->
@vite(['resources/css/app.css', 'resources/js/app.js'])
