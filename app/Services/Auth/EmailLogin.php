<?php

namespace App\Services\Auth;

use App\Mail\LoginCode;
use App\Models\OneTimeCode;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Passwordless sign-in: a six-digit code emailed to the account's address, or a signed single-use link
 * (sent with an order to accounts created at checkout). Requests for unknown addresses behave the same as
 * for known ones, so the form never reveals who has an account.
 * Send limits are not enforced in the local environment.
 */
class EmailLogin
{
    public const SENDS_PER_EMAIL = 5;

    public const EMAIL_WINDOW_SECONDS = 900;

    public const SENDS_PER_IP = 20;

    public const IP_WINDOW_SECONDS = 3600;

    public const LINK_TTL_HOURS = 24;

    public function __construct(private readonly OneTimeCodes $codes) {}

    public static function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }

    /**
     * @throws CodeThrottledException
     */
    public function sendCode(string $email, ?string $ip): void
    {
        $email = self::normalizeEmail($email);
        $emailKey = 'login-code:'.$email;
        $ipKey = 'login-code-ip:'.($ip ?? 'unknown');

        foreach ([[$emailKey, self::SENDS_PER_EMAIL], [$ipKey, self::SENDS_PER_IP]] as [$key, $max]) {
            if (! app()->isLocal() && RateLimiter::tooManyAttempts($key, $max)) {
                throw new CodeThrottledException(RateLimiter::availableIn($key));
            }
        }

        RateLimiter::hit($emailKey, self::EMAIL_WINDOW_SECONDS);
        RateLimiter::hit($ipKey, self::IP_WINDOW_SECONDS);

        $user = User::where('email', $email)->first();

        if ($user === null) {
            return;
        }

        $code = $this->codes->issue(OneTimeCode::PURPOSE_LOGIN, OneTimeCode::CHANNEL_EMAIL, $email);

        // Local development with the log mailer: one short line instead of the whole email.
        if (app()->isLocal() && config('mail.default') === 'log') {
            Log::info('Sign-in code', [
                'email' => $user->email,
                'operation' => $user->email_verified_at === null ? 'signup' : 'login',
                'code' => $code,
            ]);

            return;
        }

        Mail::to($user->email)->send(new LoginCode($user, $code));
    }

    /**
     * The user the code belongs to, or null for a wrong, expired or used code.
     */
    public function verify(string $email, string $code): ?User
    {
        $email = self::normalizeEmail($email);

        if (! $this->codes->verify(OneTimeCode::PURPOSE_LOGIN, $email, $code)) {
            return null;
        }

        return User::where('email', $email)->first();
    }

    public function linkFor(User $user): string
    {
        return URL::temporarySignedRoute('login.link', now()->addHours(self::LINK_TTL_HOURS), [
            'user' => $user->getKey(),
            'nonce' => Str::random(32),
        ]);
    }

    /**
     * Mark a signed link's nonce as used; false if it was used before.
     */
    public function consumeLink(string $nonce): bool
    {
        return Cache::add('login-link:'.hash('sha256', $nonce), true, now()->addHours(self::LINK_TTL_HOURS + 1));
    }
}
