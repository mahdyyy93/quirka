<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center rounded-full px-5 py-2 border-2 border-gallery-charcoal bg-gallery-surface text-sm font-bold text-gallery-charcoal hover:bg-gallery-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-brand focus-visible:ring-offset-2 disabled:opacity-25 transition-colors']) }}>
    {{ $slot }}
</button>
