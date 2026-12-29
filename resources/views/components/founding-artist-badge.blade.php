@props(['label' => 'Founding Artist'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full border border-gallery-accent/40 bg-gallery-accent/10 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider text-gallery-accent align-middle']) }} data-test="founding-artist-badge">
    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 1.5l2.47 5.01 5.53.8-4 3.9.94 5.5L10 14.1l-4.94 2.6.94-5.5-4-3.9 5.53-.8L10 1.5z"/></svg>
    {{ $label }}
</span>
