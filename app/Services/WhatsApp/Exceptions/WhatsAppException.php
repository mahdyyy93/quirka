<?php

namespace App\Services\WhatsApp\Exceptions;

use RuntimeException;

/**
 * Redacted WhatsApp failure: carries Meta's error code but never the request body, the phone or the token.
 */
class WhatsAppException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $httpStatus = null,
        public readonly ?string $errorCode = null,
    ) {
        parent::__construct($message);
    }

    public static function notConfigured(): self
    {
        return new self('WhatsApp messaging is not configured.', errorCode: 'not_configured');
    }
}
