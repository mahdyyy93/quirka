@props(['design', 'byline' => true])

@php $productCount = $design->listings->count(); @endphp

<div {{ $attributes->class('group min-w-0') }}>
    <a href="{{ route('shop.design', $design) }}" class="block aspect-[4/5] overflow-hidden rounded-xl bg-gallery-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-brand" aria-label="View {{ $design->title }}">
        <img src="{{ $design->imageUrl() }}" alt="{{ $design->title }}" loading="lazy" class="h-full w-full object-cover group-hover:scale-[1.03] transition-transform duration-500 ease-out">
    </a>
    <h3 class="mt-3 truncate text-[15px] font-medium text-gallery-charcoal"><a href="{{ route('shop.design', $design) }}" class="hover:underline">{{ $design->title }}</a></h3>
    <p class="mt-0.5 truncate text-sm text-gallery-muted">@if($byline)by @if($design->user)<a href="{{ $design->user->publicProfileUrl() }}" class="hover:underline">{{ $design->user->name }}</a>@else Quirka Studio @endif &middot; @endif{{ $productCount }} {{ \Illuminate\Support\Str::plural('product', $productCount) }}</p>
    @if($design->startingPrice() !== null)
        <p class="mt-1 text-base font-bold text-gallery-brand-text">from EGP {{ number_format($design->startingPrice(), 2) }}</p>
    @endif
</div>
