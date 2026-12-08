import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                gallery: {
                    ivory: 'var(--color-gallery-ivory)',
                    cream: 'var(--color-gallery-cream)',
                    charcoal: 'var(--color-gallery-charcoal)',
                    accent: 'var(--color-gallery-accent)',
                    signal: 'var(--color-gallery-signal)',
                    'accent-hover': 'var(--color-gallery-accent-hover)',
                    muted: 'var(--color-gallery-muted)',
                    border: 'var(--color-gallery-border)',
                    surface: 'var(--color-gallery-surface)',
                    'frame-backing': 'var(--color-gallery-frame-backing)',
                },
            },
            // Editorial Mono: one grotesk everywhere. `font-serif` is kept as an alias so
            // existing headings pick it up; `font-display` is the italic-friendly serif
            // used only for shelf headings and artwork titles.
            fontFamily: {
                sans: ['Inter Tight', ...defaultTheme.fontFamily.sans],
                serif: ['Inter Tight', ...defaultTheme.fontFamily.sans],
                display: ['Instrument Serif', ...defaultTheme.fontFamily.serif],
            },
            // Square corners; `rounded-full` is kept for avatars, badges and dots.
            borderRadius: {
                none: '0', sm: '0', DEFAULT: '0', md: '0', lg: '0', xl: '0', '2xl': '0', '3xl': '0',
            },
        },
    },

    plugins: [forms],
};
