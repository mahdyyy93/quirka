<x-guest-layout heading="Check your email" subheading="Enter the 6-digit code we sent to {{ $email }}.">
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login.code') }}">
        @csrf

        <div>
            <x-input-label for="code" :value="__('Sign-in code')" />
            <x-text-input id="code" class="block mt-1 w-full tracking-[0.5em] text-center text-lg" type="text" name="code"
                          inputmode="numeric" pattern="[0-9 ]*" maxlength="7" required autofocus autocomplete="one-time-code" />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-6">
            <x-primary-button>
                {{ __('Sign in') }}
            </x-primary-button>
        </div>
    </form>

    <div class="mt-7 pt-6 border-t border-gallery-border flex items-center justify-between text-sm text-gallery-muted">
        <form method="POST" action="{{ route('login.code.resend') }}">
            @csrf
            <button type="submit" class="underline-offset-4 hover:underline hover:text-gallery-charcoal">{{ __('Send a new code') }}</button>
        </form>

        <a href="{{ route('login') }}" class="underline-offset-4 hover:underline hover:text-gallery-charcoal">{{ __('Use a different email') }}</a>
    </div>
</x-guest-layout>
