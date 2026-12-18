<?php

namespace App\Contracts;

use App\Services\WhatsApp\Exceptions\WhatsAppException;

/**
 * Seam to the WhatsApp Business (Meta Cloud) API. Used only to prove a customer's phone before a
 * cash-on-delivery order; every other customer message goes by email.
 */
interface WhatsAppClient
{
    public function isAvailable(): bool;

    /**
     * Send a one-time verification code to an E.164 phone number.
     *
     * @throws WhatsAppException
     */
    public function sendVerificationCode(string $phone, string $code): void;
}
