<x-guest-layout heading="Confirm your email" subheading="We'll email a 6-digit code to {{ auth()->user()->email }}.">
    <div class="mb-4 text-sm text-gallery-muted">
        {{ __('Confirm your email address to continue. Entering the code also signs you in on this device.') }}
    </div>

    <x-input-error :messages="$errors->get('email')" class="mb-4" />

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>
                {{ __('Email me a code') }}
            </x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="underline text-sm text-gallery-muted hover:text-gallery-charcoal rounded-md">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
