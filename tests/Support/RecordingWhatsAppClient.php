<?php

namespace Tests\Support;

use App\Contracts\WhatsAppClient;

/**
 * Captures verification codes instead of sending them.
 */
class RecordingWhatsAppClient implements WhatsAppClient
{
    /** @var array<int, array{phone: string, code: string}> */
    public array $sent = [];

    public function __construct(public bool $available = true) {}

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function sendVerificationCode(string $phone, string $code): void
    {
        $this->sent[] = ['phone' => $phone, 'code' => $code];
    }

    public function lastCodeFor(string $phone): ?string
    {
        $matches = array_values(array_filter($this->sent, fn (array $message) => $message['phone'] === $phone));

        return $matches === [] ? null : end($matches)['code'];
    }
}
