@props(['src', 'framing' => null, 'alt' => ''])

{{-- An image filling its frame the way its owner framed it (see App\Support\ImageFraming). Size and shape come from the class. --}}
<span {{ $attributes->class('relative block overflow-hidden') }}>
    <img src="{{ $src }}" alt="{{ $alt }}" class="absolute inset-0 h-full w-full object-cover" style="{{ \App\Support\ImageFraming::style($framing) }}" loading="lazy">
</span>
