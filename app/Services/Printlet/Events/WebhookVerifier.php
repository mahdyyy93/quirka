<?php

namespace App\Services\Printlet\Events;

use Illuminate\Http\Request;

/**
 * Verifies a webhook delivery against the exact raw request bytes.
 *
 * Printlet's contract only says the HMAC is computed from the timestamp and the raw body with the
 * webhook secret. The header names (configurable) and the signed string below are assumptions
 * pending Printlet's answer; see docs/PRINTLET-OPEN-ITEMS.md. This is the only place to change.
 */
class WebhookVerifier
{
    public function __construct(
        protected string $secret,
        protected string $signatureHeader,
        protected string $timestampHeader,
        protected int $toleranceSeconds = 300,
    ) {}

    public static function fromConfig(): self
    {
        $config = config('services.printlet');

        return new self(
            (string) $config['webhook_secret'],
            (string) $config['webhook']['signature_header'],
            (string) $config['webhook']['timestamp_header'],
            (int) $config['webhook']['tolerance_seconds'],
        );
    }

    public function isConfigured(): bool
    {
        return $this->secret !== '';
    }

    public function verify(Request $request): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $signature = (string) $request->header($this->signatureHeader, '');
        $timestamp = (string) $request->header($this->timestampHeader, '');

        if ($signature === '' || $timestamp === '') {
            return false;
        }

        $signedAt = ctype_digit($timestamp) ? (int) $timestamp : strtotime($timestamp);

        if (! $signedAt || abs(time() - $signedAt) > $this->toleranceSeconds) {
            return false;
        }

        if (str_starts_with($signature, 'sha256=')) {
            $signature = substr($signature, 7);
        }

        return hash_equals(hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $this->secret), $signature);
    }
}
