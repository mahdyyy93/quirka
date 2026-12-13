<?php

namespace App\Services\Printlet\Exceptions;

use RuntimeException;

/**
 * Redacted Printlet failure: carries the documented ErrorResponse fields and never request bodies or secrets.
 */
class PrintletException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        string $message,
        public readonly ?int $httpStatus = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $requestId = null,
        public readonly bool $retryable = false,
        public readonly array $details = [],
        public readonly ?int $retryAfterSeconds = null,
    ) {
        parent::__construct($message);
    }

    public static function notEnabled(string $operation): self
    {
        return new self("Printlet integration is not enabled yet ({$operation}).", errorCode: 'integration_not_enabled');
    }
}
