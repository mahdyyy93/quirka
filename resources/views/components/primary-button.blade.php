<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center rounded-full px-6 py-2.5 bg-gallery-accent text-sm font-bold text-white hover:bg-gallery-accent-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-brand focus-visible:ring-offset-2 focus-visible:ring-offset-gallery-surface transition-colors']) }}>
    {{ $slot }}
</button>
