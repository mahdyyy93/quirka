/**
 * Livewire bundles Alpine. Importing both from Livewire's ESM build gives every page a single
 * Alpine instance: storefront pages with no Livewire component still get Alpine, and Livewire
 * pages no longer start a second copy (which breaks wire:click). Layouts use
 * @livewireScriptConfig instead of letting Livewire inject its own script.
 */
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';

window.Alpine = Alpine;

/**
 * Top bar state. On the landing page the bar links point at sections of the same page, so the
 * current one follows the section that was opened or scrolled to. Elsewhere `sections` is empty
 * and the server-rendered current link is left alone.
 */
Alpine.data('storefrontNav', (sections = []) => ({
    open: false,
    current: sections[0] ?? null,
    pinned: false,

    init() {
        if (sections.length === 0) {
            return;
        }

        this.openFromHash();
        this.track();
    },

    /** A section near the page end cannot reach the top, so an opened one stays current until the visitor scrolls. */
    openSection(id) {
        if (sections.includes(id) && document.getElementById(id)) {
            this.current = id;
            this.pinned = true;
        }
    },

    openFromHash() {
        this.openSection(window.location.hash.slice(1));
    },

    unpin() {
        this.pinned = false;
    },

    track() {
        if (this.pinned || sections.length === 0) {
            return;
        }

        const present = sections.filter((id) => document.getElementById(id));
        const line = this.$root.offsetHeight + window.innerHeight * 0.25;
        const passed = present.filter((id) => document.getElementById(id).getBoundingClientRect().top <= line);
        const atEnd = window.scrollY > 0 && window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2;

        this.current = (atEnd ? present.at(-1) : passed.at(-1)) ?? sections[0];
    },
}));

/**
 * Colour and size choice on a listing page. Every choice is one listing variant; picking a colour
 * keeps the size when that colour has it, else moves to the colour's first size.
 */
Alpine.data('listingPicker', ({ choices, mockups, design }) => ({
    selected: choices[0],

    get image() {
        return mockups[this.selected.id] ?? design;
    },

    pickColor(color) {
        const inColor = choices.filter((choice) => choice.color === color);
        this.selected = inColor.find((choice) => choice.size === this.selected.size) ?? inColor[0];
    },

    offers(size) {
        return choices.some((choice) => choice.color === this.selected.color && choice.size === size);
    },

    pickSize(size) {
        this.selected = choices.find((choice) => choice.color === this.selected.color && choice.size === size) ?? this.selected;
    },
}));

Livewire.start();
