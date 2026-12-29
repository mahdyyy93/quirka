<?php

namespace App\Livewire;

use App\Enums\ContactChannel;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Services\Auth\EmailLogin;
use App\Support\EgyptianPhone;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Public "Contact us" form. Messages are answered by staff from the back office on the channel chosen here.
 */
#[Layout('layouts.app')]
#[Title('Contact us')]
class ContactUs extends Component
{
    public const MAX_MESSAGES = 5;

    public const WINDOW_SECONDS = 600;

    public string $name = '';

    public string $email = '';

    public string $channel = ContactChannel::EMAIL->value;

    public string $phone = '';

    public string $message = '';

    /** Honeypot: hidden from people, so only bots fill it in. */
    public string $website = '';

    public bool $sent = false;

    public function mount(): void
    {
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        $this->name = $user->name;
        $this->email = $user->email;

        $phone = EgyptianPhone::normalize($user->customer?->phone);
        $this->phone = $phone === null ? '' : EgyptianPhone::display($phone);
    }

    public function send(): void
    {
        $this->name = Str::squish($this->name);
        $this->email = EmailLogin::normalizeEmail($this->email);
        $this->message = trim($this->message);

        $wantsWhatsApp = $this->channel === ContactChannel::WHATSAPP->value;

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [$wantsWhatsApp ? 'nullable' : 'required', 'email', 'max:255'],
            'channel' => ['required', Rule::enum(ContactChannel::class)],
            'phone' => $wantsWhatsApp
                ? ['required', function (string $attribute, mixed $value, \Closure $fail): void {
                    if (EgyptianPhone::normalize((string) $value) === null) {
                        $fail('Enter an Egyptian mobile number, e.g. 010 1234 5678.');
                    }
                }]
                : [],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ], [
            'phone.required' => 'Enter your WhatsApp number so we can reply there.',
        ]);

        if ($this->website !== '') {
            $this->sent = true;

            return;
        }

        $this->throttle();

        $contactMessage = ContactMessage::create([
            'user_id' => Auth::id(),
            'name' => $this->name,
            'email' => $this->email !== '' ? $this->email : null,
            'phone' => $wantsWhatsApp ? EgyptianPhone::normalize($this->phone) : null,
            'preferred_channel' => $this->channel,
            'message' => $this->message,
        ]);

        if (filled(config('shop.support_email'))) {
            Mail::to(config('shop.support_email'))->queue(new ContactMessageReceived($contactMessage));
        }

        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.contact-us', ['channels' => ContactChannel::cases()]);
    }

    private function throttle(): void
    {
        $key = 'contact-us:'.(Auth::id() ?? request()->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_MESSAGES)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            throw ValidationException::withMessages([
                'message' => "You've sent several messages already. Please try again in {$minutes} ".Str::plural('minute', $minutes).'.',
            ]);
        }

        RateLimiter::hit($key, self::WINDOW_SECONDS);
    }
}
