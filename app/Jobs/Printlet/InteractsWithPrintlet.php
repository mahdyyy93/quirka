<?php

namespace App\Jobs\Printlet;

use App\Services\Printlet\Exceptions\PrintletAuthenticationException;
use App\Services\Printlet\Exceptions\PrintletException;
use Illuminate\Support\Facades\Log;

/**
 * Shared failure policy for Printlet jobs: retryable errors are released back to the queue (honouring
 * Retry-After), everything else is handed to the job's permanent-failure handler. Only the error
 * code and request id are logged.
 */
trait InteractsWithPrintlet
{
    /**
     * @param  callable(PrintletException): mixed  $onPermanentFailure
     */
    protected function handlePrintletFailure(PrintletException $e, callable $onPermanentFailure): void
    {
        Log::warning('Printlet job failed', [
            'job' => static::class,
            'code' => $e->errorCode,
            'request_id' => $e->requestId,
            'retryable' => $e->retryable,
        ]);

        if ($e->retryable && ! $e instanceof PrintletAuthenticationException && $this->attempts() < $this->maxAttempts()) {
            $this->release($e->retryAfterSeconds ?? min(600, 15 << max(0, $this->attempts() - 1)));

            return;
        }

        $onPermanentFailure($e);
    }

    protected function maxAttempts(): int
    {
        return $this->tries > 0 ? $this->tries : 8;
    }
}
