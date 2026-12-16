<?php

namespace App\Services\Printlet\Events;

use Illuminate\Http\Request;

/**
 * Verifies a webhook delivery against the exact raw request bytes, per the spec's `webhooks.event`:
 * `Printlet-Signature` carries one or more comma-separated `v1=<lowercase hex>` entries, each an
 * HMAC-SHA256 of "{Printlet-Timestamp}.{raw body}" with the webhook secret; `Printlet-Timestamp` is
 * Unix seconds. During a secret rotation the header carries `v1=<new>,v1=<previous>` for 24 hours,
 * so a delivery is accepted when any entry matches.
 */
class WebhookVerifier
{
    public function __construct(
        protected string $secret,
        protected string $signatureHeader = 'Printlet-Signature',
        protected string $timestampHeader = 'Printlet-Timestamp',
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

        $signatureHeader = (string) $request->header($this->signatureHeader, '');
        $timestamp = (string) $request->header($this->timestampHeader, '');

        if ($signatureHeader === '' || ! ctype_digit($timestamp)) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > $this->toleranceSeconds) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $this->secret);

        foreach (explode(',', $signatureHeader) as $entry) {
            $entry = trim($entry);

            if (str_starts_with($entry, 'v1=') && hash_equals($expected, substr($entry, 3))) {
                return true;
            }
        }

        return false;
    }
}
