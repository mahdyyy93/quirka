@php
    $progress = $referrals['progress'];
    $current = $progress['current'];
    $next = $progress['next'];
    $percent = fn (float $waive) => rtrim(rtrim(number_format($waive * 100, 1), '0'), '.').'%';
@endphp

<div class="bg-white rounded-xl border border-gallery-border p-6 sm:p-8 shadow-sm" data-test="referral-card">
    <div class="border-b border-gallery-border pb-4 mb-6">
        <h3 class="font-medium text-lg text-gallery-charcoal">Refer &amp; earn</h3>
        @if (auth()->user()?->isFoundingArtist())
            <x-founding-artist-badge class="mt-2" label="You're a Founding Artist" />
        @endif
        <p class="text-xs text-gallery-muted mt-1">Share your link. Bring in buyers and you keep more of every sale of your own designs.</p>
    </div>

    <div x-data="{ copied: false }" class="flex flex-col sm:flex-row gap-3">
        <input type="text" readonly value="{{ $referrals['link'] }}" x-ref="link"
               class="flex-1 rounded-md border border-gallery-border bg-gallery-cream px-3 py-2 text-sm text-gallery-charcoal"
               aria-label="Your referral link" />
        <button type="button"
                x-on:click="navigator.clipboard.writeText($refs.link.value); copied = true; setTimeout(() => copied = false, 2000)"
                class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-gallery-charcoal text-white text-sm font-medium">
            <span x-show="! copied">Copy link</span>
            <span x-show="copied" x-cloak>Copied</span>
        </button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mt-6">
        <div>
            <span class="text-xs uppercase tracking-wider text-gallery-muted font-semibold">Orders from your link</span>
            <div class="text-2xl font-semibold text-gallery-charcoal mt-1">{{ $referrals['orders'] }}</div>
        </div>
        <div>
            <span class="text-xs uppercase tracking-wider text-gallery-muted font-semibold">Sales from your link</span>
            <div class="text-2xl font-semibold text-gallery-charcoal mt-1">
                <span class="text-xs font-normal text-gallery-muted uppercase">EGP</span>
                {{ number_format($referrals['revenue'], 2) }}
            </div>
        </div>
        <div>
            <span class="text-xs uppercase tracking-wider text-gallery-muted font-semibold">Delivered, last {{ $referrals['window_days'] }} days</span>
            <div class="text-2xl font-semibold text-gallery-accent mt-1">{{ $progress['count'] }}</div>
        </div>
    </div>

    <div class="mt-6 p-4 rounded-md bg-gallery-cream border border-gallery-border text-sm text-gallery-charcoal space-y-1">
        @if ($current)
            <p>You keep <strong>{{ $percent($current['waive']) }}</strong> of Quirka's cut on your sales right now.</p>
        @endif
        @if ($next)
            <p>
                {{ $progress['count'] }} / {{ $next['delivered_orders'] }} delivered referred orders in the last {{ $referrals['window_days'] }} days.
                Reach {{ $next['delivered_orders'] }} to keep {{ $percent($next['waive']) }} of Quirka's cut on your sales.
            </p>
        @elseif ($current)
            <p>You've reached the top tier.</p>
        @endif
    </div>

    <p class="text-xs text-gallery-muted mt-4 leading-relaxed">
        Orders placed within {{ $referrals['cookie_days'] }} days of someone clicking your link are credited to you. Your tier counts delivered orders
        from the last {{ $referrals['window_days'] }} days and applies to new sales of your designs; prices for buyers don't change.
    </p>
</div>
