import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** A theme variable from resources/css/app.css that also supports opacity modifiers (bg-gallery-cream/60). */
const themed = (name) => `color-mix(in srgb, var(--color-gallery-${name}) calc(<alpha-value> * 100%), transparent)`;

const ink = {
    50: '#f8f7fc', 100: '#f1eff8', 200: '#e4e0f0', 300: '#cfc9e0', 400: '#857d9f', 500: '#655d85',
    600: '#51496f', 700: '#3e3560', 800: '#2c2350', 900: '#1e1247', 950: '#130a30',
};

const violet = {
    50: '#f3f0ff', 100: '#e7e1ff', 200: '#d3c9ff', 300: '#b3a3ff', 400: '#8a73fb', 500: '#6a4ff2',
    600: '#4b2ee8', 700: '#3c22c4', 800: '#311d9c', 900: '#281a78', 950: '#1a1050',
};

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
                    ivory: themed('ivory'),
                    cream: themed('cream'),
                    charcoal: themed('charcoal'),
                    accent: themed('accent'),
                    signal: themed('signal'),
                    'accent-hover': themed('accent-hover'),
                    muted: themed('muted'),
                    border: themed('border'),
                    surface: themed('surface'),
                    'frame-backing': themed('frame-backing'),
                    brand: themed('brand'),
                    'brand-text': themed('brand-text'),
                    sand: themed('sand'),
                    lilac: themed('lilac'),
                    rule: themed('rule'),
                },
                // Neutrals carry a hint of the violet ink, so older gray/stone/zinc classes match the theme.
                gray: ink,
                stone: ink,
                zinc: ink,
                neutral: ink,
                indigo: violet,
            },
            // Editorial Bands: Inter Tight everywhere. `font-serif` and `font-display` stay as aliases.
            fontFamily: {
                sans: ['Inter Tight', ...defaultTheme.fontFamily.sans],
                serif: ['Inter Tight', ...defaultTheme.fontFamily.sans],
                display: ['Inter Tight', ...defaultTheme.fontFamily.sans],
            },
            // Headlines are semi-bold and tightly set, so `font-bold` is 600 here.
            fontWeight: { bold: '600' },
            letterSpacing: { tight: '-0.035em' },
            // Square corners and flat surfaces. `rounded-full` stays for avatars, dots and colour swatches.
            borderRadius: {
                DEFAULT: '0', sm: '0', md: '0', lg: '0', xl: '0', '2xl': '0', '3xl': '0',
            },
            boxShadow: { sm: 'none', DEFAULT: 'none', md: 'none' },
        },
    },

    plugins: [forms],
};
