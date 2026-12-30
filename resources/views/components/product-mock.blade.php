@props(['type', 'src' => null])

{{-- A drawn product carrying a design, for the "one design, many products" picture. Without a design it shows a plain gradient. --}}
@php
    [$box, $shape, $print] = match ($type) {
        'tee' => ['h-40 w-40 sm:h-48 sm:w-48', 'bg-[#16131f] [clip-path:polygon(28%_0,40%_7%,60%_7%,72%_0,100%_17%,89%_37%,77%_31%,77%_100%,23%_100%,23%_31%,11%_37%,0_17%)]', 'left-[34%] top-[26%] h-[44%] w-[32%]'],
        'keychain' => ['h-28 w-28 sm:h-32 sm:w-32', 'rounded-full border-[6px] border-white bg-white shadow-xl', 'inset-0 h-full w-full rounded-full'],
        default => ['h-44 w-32 sm:h-52 sm:w-40', 'border-8 border-[#16131f] bg-white shadow-xl', 'inset-0 h-full w-full'],
    };
@endphp

<div {{ $attributes->class(['relative', $box]) }} aria-hidden="true">
    <div class="absolute inset-0 {{ $shape }}">
        @if($src)
            <img src="{{ $src }}" alt="" loading="lazy" class="absolute object-cover {{ $print }}">
        @else
            <span class="absolute bg-gradient-to-br from-[#ffd166] via-[#ff6b4a] to-[#4b2ee8] {{ $print }}"></span>
        @endif
    </div>
</div>
