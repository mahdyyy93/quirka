@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gallery-border bg-white text-gallery-charcoal placeholder-gallery-muted focus:border-gallery-accent focus:ring-gallery-accent rounded-md shadow-sm']) }}>
