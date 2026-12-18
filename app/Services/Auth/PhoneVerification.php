<?php

namespace App\Services\Auth;

use App\Contracts\WhatsAppClient;
use App\Models\OneTimeCode;
use App\Services\WhatsApp\Exceptions\WhatsAppException;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Proves a customer owns a phone by sending a one-time code over WhatsApp. Sends are throttled per phone
 * and per client IP, since every message is billed by Meta.
 */
class PhoneVerification
{
    public const SENDS_PER_PHONE = 3;

    public const PHONE_WINDOW_SECONDS = 900;

    public const SENDS_PER_IP = 10;

    public const IP_WINDOW_SECONDS = 3600;

    public function __construct(
        private readonly OneTimeCodes $codes,
        private readonly WhatsAppClient $whatsApp,
    ) {}

    public function isAvailable(): bool
    {
        return $this->whatsApp->isAvailable();
    }

    /**
     * @throws CodeThrottledException
     * @throws WhatsAppException
     */
    public function send(string $phone, ?string $ip): void
    {
        $phoneKey = 'phone-code:'.$phone;
        $ipKey = 'phone-code-ip:'.($ip ?? 'unknown');

        foreach ([[$phoneKey, self::SENDS_PER_PHONE], [$ipKey, self::SENDS_PER_IP]] as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw new CodeThrottledException(RateLimiter::availableIn($key));
            }
        }

        RateLimiter::hit($phoneKey, self::PHONE_WINDOW_SECONDS);
        RateLimiter::hit($ipKey, self::IP_WINDOW_SECONDS);

        $code = $this->codes->issue(OneTimeCode::PURPOSE_PHONE, OneTimeCode::CHANNEL_WHATSAPP, $phone);

        $this->whatsApp->sendVerificationCode($phone, $code);
    }

    public function verify(string $phone, string $code): bool
    {
        return $this->codes->verify(OneTimeCode::PURPOSE_PHONE, $phone, $code);
    }
}
