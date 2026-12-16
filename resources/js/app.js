/**
 * Livewire bundles Alpine. Importing both from Livewire's ESM build gives every page a single
 * Alpine instance: storefront pages with no Livewire component still get Alpine, and Livewire
 * pages no longer start a second copy (which breaks wire:click). Layouts use
 * @livewireScriptConfig instead of letting Livewire inject its own script.
 */
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';

window.Alpine = Alpine;

Livewire.start();
