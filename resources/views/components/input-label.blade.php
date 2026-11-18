@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm text-gallery-charcoal']) }}>
    {{ $value ?? $slot }}
</label>
