<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppClient;
use App\Services\WhatsApp\Exceptions\WhatsAppException;

/**
 * Bound while WHATSAPP_* settings are missing: phone verification is unavailable, never skipped.
 */
class UnavailableWhatsAppClient implements WhatsAppClient
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function sendVerificationCode(string $phone, string $code): void
    {
        throw WhatsAppException::notConfigured();
    }
}
