<?php

namespace App\Services\Auth;

use RuntimeException;

/**
 * Too many codes were requested for a destination or from a client; retry after the given seconds.
 */
class CodeThrottledException extends RuntimeException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct("Too many codes requested. Try again in {$retryAfterSeconds} seconds.");
    }
}
