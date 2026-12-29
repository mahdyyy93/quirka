@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'url' => null,
    'type' => 'website',
])

@php
    $siteName = config('app.name', 'Quirka');
    $title = $title ? \Illuminate\Support\Str::limit(trim($title), 90) : $siteName;
    $description = \Illuminate\Support\Str::limit(trim(strip_tags((string) ($description ?: 'Original art by independent Egyptian artists, printed on demand on posters, apparel and more.'))), 200);
    $image = $image ?: asset('images/quirka-logo.jpg');
    $image = \Illuminate\Support\Str::startsWith($image, ['http://', 'https://']) ? $image : url($image);
    $url = $url ?: url()->current();
@endphp

<meta name="description" content="{{ $description }}">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $url }}">
<meta property="og:image" content="{{ $image }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $image }}">
