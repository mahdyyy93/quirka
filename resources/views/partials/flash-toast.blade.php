{{-- Global success/error flash, shown bottom-right on every page that includes it. --}}
@if(session('success') || session('error'))
    <div
        x-data="{ visible: true }"
        x-init="setTimeout(() => visible = false, 5000)"
        x-show="visible"
        x-transition.opacity
        role="status"
        aria-live="polite"
        class="fixed bottom-5 right-5 left-5 sm:left-auto sm:max-w-sm z-50 border px-4 py-3 shadow-lg flex items-start gap-3 text-xs leading-relaxed {{ session('success') ? 'border-gallery-border bg-white text-gallery-charcoal' : 'border-red-200 bg-red-50 text-red-800' }}"
    >
        <p class="flex-1">{{ session('success') ?? session('error') }}</p>
        <button type="button" @click="visible = false" aria-label="Dismiss notification" class="opacity-60 hover:opacity-100 transition-opacity">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
@endif
