<x-guest-layout heading="Join Quirka" subheading="Collect or sell contemporary art editions.">
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <!-- Account Type Selection -->
        <div class="mb-5" x-data="{ accountType: '{{ old('account_type', 'customer') }}' }">
            <x-input-label :value="__('I am joining as:')" class="mb-2 text-xs uppercase tracking-wider font-semibold text-gallery-muted" />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <!-- Customer Option -->
                <label
                    @click="accountType = 'customer'"
                    :class="accountType === 'customer' ? 'border-gallery-accent bg-gallery-cream ring-2 ring-gallery-accent' : 'border-gallery-border hover:border-gallery-muted'"
                    class="relative flex flex-col p-3.5 border rounded-xl cursor-pointer transition-all bg-gallery-surface shadow-2xs"
                >
                    <div class="flex items-center justify-between mb-1.5">
                        <div class="flex items-center gap-2">
                            <span class="text-base">🛍️</span>
                            <span class="font-bold text-sm text-gallery-charcoal">Customer</span>
                        </div>
                        <input
                            type="radio"
                            name="account_type"
                            value="customer"
                            x-model="accountType"
                            class="text-gallery-accent focus:ring-gallery-accent border-gallery-border"
                        >
                    </div>
                    <span class="text-xs text-gallery-muted leading-normal">
                        Browse, discover unique artworks, and place orders.
                    </span>
                </label>

                <!-- Artist Option -->
                <label
                    @click="accountType = 'artist'"
                    :class="accountType === 'artist' ? 'border-gallery-accent bg-gallery-cream ring-2 ring-gallery-accent' : 'border-gallery-border hover:border-gallery-muted'"
                    class="relative flex flex-col p-3.5 border rounded-xl cursor-pointer transition-all bg-gallery-surface shadow-2xs"
                >
                    <div class="flex items-center justify-between mb-1.5">
                        <div class="flex items-center gap-2">
                            <span class="text-base">🎨</span>
                            <span class="font-bold text-sm text-gallery-charcoal">Artist</span>
                        </div>
                        <input
                            type="radio"
                            name="account_type"
                            value="artist"
                            x-model="accountType"
                            class="text-gallery-accent focus:ring-gallery-accent border-gallery-border"
                        >
                    </div>
                    <span class="text-xs text-gallery-muted leading-normal">
                        Upload artwork and manage your products.
                    </span>
                </label>
            </div>
            <x-input-error :messages="$errors->get('account_type')" class="mt-2" />
        </div>

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-6">
            <a class="text-sm text-gallery-muted hover:text-gallery-charcoal underline-offset-4 hover:underline rounded-md focus:outline-none focus:ring-2 focus:ring-gallery-accent" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
