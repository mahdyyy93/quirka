<div class="py-8 lg:py-14">
    <div class="max-w-[1520px] mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-2 gap-10 lg:gap-16">
        <div>
            <h1 class="font-sans font-semibold text-5xl sm:text-6xl lg:text-7xl leading-[0.92] tracking-[-0.045em] text-gallery-charcoal">Contact us</h1>
            <p class="mt-6 max-w-md text-[17px] leading-snug text-gallery-charcoal">
                Have a question about an order, a design or selling your art? Send us a message and we'll reply by email or WhatsApp, whichever you prefer.
            </p>
            <p class="mt-4 max-w-md text-sm leading-relaxed text-gallery-muted">Asking about an order? Include its number so we can find it quickly.</p>
        </div>

        <div class="border-t border-gallery-charcoal pt-6">
            @if ($sent)
                <div role="status" data-test="contact-sent">
                    <h2 class="text-2xl font-semibold tracking-tight text-gallery-charcoal">Message sent</h2>
                    <p class="mt-2 text-gallery-charcoal">
                        Thanks, {{ $name }}. We'll reply {{ $channel === 'whatsapp' ? 'on WhatsApp at' : 'by email to' }}
                        <span class="font-semibold break-words" dir="ltr">{{ $channel === 'whatsapp' ? $phone : $email }}</span>.
                    </p>
                    <a href="{{ route('shop.index') }}" class="btn-solid mt-6">Back to the collection</a>
                </div>
            @else
                <form wire:submit="send" class="space-y-6" novalidate>
                    <div>
                        <x-input-label for="contact-name" value="Name" />
                        <x-text-input id="contact-name" type="text" wire:model="name" maxlength="255" required autocomplete="name" class="block mt-1 w-full" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <fieldset>
                        <legend class="block font-medium text-sm text-gallery-charcoal">How should we reply?</legend>
                        <div class="mt-2 flex flex-wrap gap-x-8 gap-y-2">
                            @foreach ($channels as $option)
                                <label wire:key="channel-{{ $option->value }}" class="inline-flex items-center gap-2 py-1 text-gallery-charcoal cursor-pointer">
                                    <input type="radio" name="channel" value="{{ $option->value }}" wire:model.live="channel" class="border-gallery-border text-gallery-accent focus:ring-gallery-accent">
                                    {{ $option->label() }}
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('channel')" class="mt-2" />
                    </fieldset>

                    @if ($channel === 'whatsapp')
                        <div wire:key="contact-phone-field">
                            <x-input-label for="contact-phone" value="WhatsApp number" />
                            <x-text-input id="contact-phone" type="tel" wire:model="phone" maxlength="30" required autocomplete="tel" placeholder="010 1234 5678" class="block mt-1 w-full" />
                            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                        </div>
                    @endif

                    <div wire:key="contact-email-field">
                        <x-input-label for="contact-email" :value="$channel === 'whatsapp' ? 'Email (optional)' : 'Email'" />
                        <x-text-input id="contact-email" type="email" wire:model="email" maxlength="255" :required="$channel !== 'whatsapp'" autocomplete="email" class="block mt-1 w-full" />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="contact-message" value="Message" />
                        <textarea id="contact-message" wire:model="message" rows="6" maxlength="3000" required
                            class="block mt-1 w-full border-gallery-border bg-white text-gallery-charcoal placeholder-gallery-muted focus:border-gallery-accent focus:ring-gallery-accent rounded-md shadow-sm"></textarea>
                        <x-input-error :messages="$errors->get('message')" class="mt-2" />
                    </div>

                    <div class="hidden" aria-hidden="true">
                        <label for="contact-website">Leave this empty</label>
                        <input id="contact-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
                    </div>

                    <x-primary-button wire:loading.attr="disabled" wire:target="send">Send message</x-primary-button>
                </form>
            @endif
        </div>
    </div>
</div>
