<x-app-layout>
    <div class="py-12">
        <div class="max-w-md mx-auto px-4 sm:px-6">
            <div class="bg-white rounded-2xl shadow-sm border border-gallery-rule p-6 sm:p-8">
                <h1 class="text-4xl font-bold leading-none tracking-tight text-gray-900">Confirm your phone</h1>
                <p class="text-sm text-gray-500 mt-2">
                    We sent a 6-digit code on WhatsApp to <span class="font-semibold text-gray-800 whitespace-nowrap" dir="ltr">{{ $phone }}</span>.
                    Enter it to place your cash-on-delivery order.
                </p>

                @if (session('status'))
                    <p class="mt-4 text-sm text-green-700">{{ session('status') }}</p>
                @endif

                <form method="POST" action="{{ route('checkout.verify-phone') }}" class="mt-6">
                    @csrf
                    <label for="code" class="block text-sm font-medium text-gray-700 mb-1">WhatsApp code</label>
                    <input type="text" id="code" name="code" required autofocus
                        inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code"
                        class="w-full border border-gray-200 rounded-lg px-4 py-3 text-center text-lg tracking-[0.5em] focus:outline-none focus:ring-2 focus:ring-gray-900 @error('code') border-red-400 @enderror">
                    @error('code') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    @error('email')
                        <p class="text-red-500 text-xs mt-1">{{ $message }} <a href="{{ route('login') }}" class="underline">Sign in</a></p>
                    @enderror

                    <button type="submit" class="mt-5 w-full bg-gallery-accent text-white font-semibold py-3 hover:bg-gallery-accent-hover transition-colors">
                        Confirm and place order
                    </button>
                </form>

                <div class="mt-6 pt-5 border-t border-gray-100 flex items-center justify-between text-sm text-gray-500">
                    <form method="POST" action="{{ route('checkout.verify-phone.resend') }}">
                        @csrf
                        <button type="submit" class="hover:text-gray-800 underline-offset-4 hover:underline">Send a new code</button>
                    </form>
                    <a href="{{ $pending['source'] === \App\Services\Checkout\CheckoutFlow::SOURCE_CART ? route('checkout.show') : route('order-now.show') }}"
                       class="hover:text-gray-800 underline-offset-4 hover:underline">Change number</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
