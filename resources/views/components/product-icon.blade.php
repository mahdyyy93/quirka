@props(['name'])

{{-- Two-tone icon for a catalog product, chosen from words in its name. Unknown products get a gift box. --}}
@php
    $key = \Illuminate\Support\Str::lower($name);
    $is = fn (string ...$words) => \Illuminate\Support\Str::contains($key, $words);
    [$fill, $path] = match (true) {
        $is('hoodie', 'sweat') => ['#4fc9b5', 'M8 4h8l5 4-2 5-2-1v8H7v-8l-2 1-2-5 5-4Zm0 0c0 3 1.5 5 4 5s4-2 4-5M9.5 15h5'],
        $is('shirt', 'tee', 'tank') => ['#8db8ff', 'M8 4 3 7l2 5 2-1v9h10v-9l2 1 2-5-5-3c-.6 1.6-2 2.5-4 2.5S8.600 5.600 8 4Z'],
        $is('key') => ['#ffd166', 'M12 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm0 0v3m-5 0h10v9H7v-9Z'],
        $is('phone', 'case') => ['#4fc9b5', 'M7 3h10v18H7V3Zm2.500 2.500h3v3h-3v-3Z'],
        $is('mug', 'cup') => ['#ffb48a', 'M5 6h11v13H5V6Zm11 3h2.500a1.500 1.500 0 0 1 1.500 1.500v3a1.500 1.500 0 0 1-1.500 1.500H16'],
        $is('sticker') => ['#ff9ecb', 'M4 4h16v10l-6 6H4V4Zm16 10h-6v6'],
        $is('tote', 'bag') => ['#ffd166', 'M5 9h14l1 12H4L5 9Zm3.500 0V7a3.500 3.500 0 0 1 7 0v2'],
        $is('pillow', 'cushion', 'blanket') => ['#b3a3ff', 'M4 5c3 1.500 13 1.500 16 0-1.500 3-1.500 11 0 14-3-1.500-13-1.500-16 0 1.500-3 1.500-11 0-14Z'],
        $is('poster', 'frame', 'print', 'canvas', 'wall') => ['#ffd166', 'M5 3h14v18H5V3Zm3 3h8v12H8V6Z'],
        default => ['#ff9ecb', 'M4 9h16v11H4V9Zm8 0v11M4 9l1-3h14l1 3M12 6c-1-3-5-3-5-1 0 1 2 1 5 1Zm0 0c1-3 5-3 5-1 0 1-2 1-5 1Z'],
    };
@endphp

<svg {{ $attributes->class(['shrink-0', 'h-6 w-6' => ! \Illuminate\Support\Str::contains((string) $attributes->get('class'), 'h-')]) }} viewBox="0 0 24 24" aria-hidden="true">
    <path d="{{ $path }}" fill="{{ $fill }}" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" stroke-linecap="round" fill-rule="evenodd"/>
</svg>
