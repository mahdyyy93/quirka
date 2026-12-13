<?php

namespace App\Services\Printlet\Exceptions;

/**
 * The API key was rejected (invalid or revoked). Never retryable.
 */
class PrintletAuthenticationException extends PrintletException {}
