@props([
    'src' => null,
    'framing' => null,
    'input',
    'name' => null,
    'model' => null,
    'shape' => 'circle',
    'label' => 'Adjust',
])

{{--
    Drag to reposition and slide to zoom an image inside its frame. Follows the file input `input` (a
    newly chosen file is previewed and re-centred). Submits the framing as name[x|y|zoom] hidden fields in a
    plain form, or sets the Livewire property `model`.
--}}
@php $initial = \App\Support\ImageFraming::normalize($framing); @endphp

<div
    x-data="{
        src: @js($src),
        x: {{ $initial['x'] }}, y: {{ $initial['y'] }}, zoom: {{ $initial['zoom'] }},
        dragging: false, startX: 0, startY: 0, fromX: 0, fromY: 0,
        pick(fileInput) {
            const file = fileInput.files && fileInput.files[0];
            if (! file || ! file.type.startsWith('image/')) return;
            this.src = URL.createObjectURL(file);
            this.reset();
        },
        reset() { this.x = 50; this.y = 50; this.zoom = 1; this.sync(); },
        start(event) {
            this.dragging = true; this.startX = event.clientX; this.startY = event.clientY; this.fromX = this.x; this.fromY = this.y;
            event.target.setPointerCapture?.(event.pointerId);
        },
        move(event) {
            if (! this.dragging) return;
            const box = this.$refs.frame.getBoundingClientRect();
            const clamp = (value) => Math.min(100, Math.max(0, value));
            this.x = clamp(this.fromX - (event.clientX - this.startX) / box.width * 100 / this.zoom);
            this.y = clamp(this.fromY - (event.clientY - this.startY) / box.height * 100 / this.zoom);
        },
        stop() { if (this.dragging) { this.dragging = false; this.sync(); } },
        nudge(dx, dy) { this.x = Math.min(100, Math.max(0, this.x + dx)); this.y = Math.min(100, Math.max(0, this.y + dy)); this.sync(); },
        sync() {
            @if ($model)
                $wire.$set(@js($model), { x: Math.round(this.x * 100) / 100, y: Math.round(this.y * 100) / 100, zoom: Number(this.zoom) }, false);
            @endif
        },
        get imageStyle() { return `object-position: ${this.x}% ${this.y}%; transform-origin: ${this.x}% ${this.y}%; transform: scale(${this.zoom});`; },
    }"
    x-on:change.window="if ($event.target.id === @js($input)) pick($event.target)"
    x-show="src"
    @if (! $src) x-cloak @endif
    wire:ignore
    {{ $attributes->class('mt-3') }}
    data-test="image-framer"
>
    <p class="text-xs font-medium text-gray-700">{{ $label }} <span class="font-normal text-gray-500">· drag to move, slide to zoom</span></p>
    <div class="mt-2 flex flex-wrap items-center gap-4">
        <div
            x-ref="frame"
            tabindex="0"
            role="img"
            aria-label="Image framing preview. Use the arrow keys to move the image."
            @class([
                'relative overflow-hidden border border-gray-300 bg-gray-100 touch-none select-none cursor-grab focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                'h-40 w-40 rounded-full' => $shape === 'circle',
                'aspect-[4/1] w-full max-w-xl rounded-md' => $shape !== 'circle',
            ])
            :class="dragging && 'cursor-grabbing'"
            @pointerdown.prevent="start($event)"
            @pointermove="move($event)"
            @pointerup="stop()"
            @pointercancel="stop()"
            @keydown.left.prevent="nudge(-2, 0)"
            @keydown.right.prevent="nudge(2, 0)"
            @keydown.up.prevent="nudge(0, -2)"
            @keydown.down.prevent="nudge(0, 2)"
        >
            <img :src="src" alt="" draggable="false" class="pointer-events-none absolute inset-0 h-full w-full object-cover" :style="imageStyle">
        </div>
        <div class="flex min-w-[12rem] flex-1 items-center gap-3">
            <label class="sr-only" for="{{ $input }}-zoom">Zoom</label>
            <span class="text-xs text-gray-500" aria-hidden="true">&minus;</span>
            <input id="{{ $input }}-zoom" type="range" min="{{ \App\Support\ImageFraming::MIN_ZOOM }}" max="{{ \App\Support\ImageFraming::MAX_ZOOM }}" step="0.05" x-model.number="zoom" @change="sync()" class="w-full accent-indigo-600">
            <span class="text-xs text-gray-500" aria-hidden="true">+</span>
            <button type="button" @click="reset()" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Reset</button>
        </div>
    </div>

    @if ($name)
        <input type="hidden" name="{{ $name }}[x]" :value="x">
        <input type="hidden" name="{{ $name }}[y]" :value="y">
        <input type="hidden" name="{{ $name }}[zoom]" :value="zoom">
    @endif
</div>
