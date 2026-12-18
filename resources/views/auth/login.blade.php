<x-guest-layout heading="Welcome back" subheading="Enter your email and we'll send you a sign-in code.">
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gallery-border text-gallery-accent shadow-sm focus:ring-gallery-accent" name="remember">
                <span class="ms-2 text-sm text-gallery-muted">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-6">
            <x-primary-button>
                {{ __('Email me a code') }}
            </x-primary-button>
        </div>

        @if (Route::has('register'))
            <p class="mt-7 pt-6 border-t border-gallery-border text-center text-sm text-gallery-muted">
                {{ __("New to Quirka?") }}
                <a href="{{ route('register') }}" class="font-semibold text-gallery-accent hover:text-gallery-accent-hover">{{ __('Create an account') }}</a>
            </p>
        @endif
    </form>
</x-guest-layout>
