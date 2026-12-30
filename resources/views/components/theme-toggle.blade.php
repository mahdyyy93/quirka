{{-- Light/dark switch. State lives on <html class="theme-charcoal"> and in localStorage (see partials.theme-init). --}}
<button
    type="button"
    x-data="{
        dark: document.documentElement.classList.contains('theme-charcoal'),
        toggle() {
            this.dark = ! this.dark;
            document.documentElement.classList.toggle('theme-charcoal', this.dark);
            try { localStorage.setItem('quirka-theme', this.dark ? 'dark' : 'light'); } catch (e) {}
        },
    }"
    x-on:click="toggle()"
    x-bind:aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'"
    x-bind:aria-pressed="dark"
    {{ $attributes->merge(['class' => 'inline-flex items-center justify-center p-2 rounded-full text-gallery-charcoal hover:bg-gallery-cream focus:outline-none focus-visible:ring-2 focus-visible:ring-gallery-charcoal transition-colors']) }}
>
    {{-- Sun (shown in dark mode) --}}
    <svg x-cloak x-show="dark" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 3v1.5M12 19.5V21M4.22 4.22l1.06 1.06M18.72 18.72l1.06 1.06M3 12h1.5M19.5 12H21M4.22 19.78l1.06-1.06M18.72 5.28l1.06-1.06M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
    </svg>
    {{-- Moon (shown in light mode) --}}
    <svg x-show="! dark" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
    </svg>
</button>
