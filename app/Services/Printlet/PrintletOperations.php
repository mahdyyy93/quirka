<?php

namespace App\Services\Printlet;

use App\Models\PrintletOperation;
use App\Services\Printlet\Exceptions\PrintletException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Persists the Idempotency-Key for each logical Printlet operation. A retry of the same operation
 * with the same payload reuses the stored key; a changed payload (or a finished operation being
 * deliberately redone) gets a fresh one.
 */
class PrintletOperations
{
    /**
     * Run $call with the operation's Idempotency-Key and record the outcome.
     *
     * @template T
     *
     * @param  array<string, mixed>  $payload  Anything that defines "the same request".
     * @param  callable(string): T  $call
     * @param  (callable(T): ?string)|null  $resourceId
     * @return T
     */
    public function run(Model $subject, string $operation, array $payload, callable $call, ?callable $resourceId = null): mixed
    {
        $record = $this->recordFor($subject, $operation, $payload);
        $record->increment('attempts');

        try {
            $result = $call($record->idempotency_key);
        } catch (PrintletException $e) {
            $record->update(['last_error_code' => $e->errorCode, 'last_request_id' => $e->requestId]);

            throw $e;
        }

        $record->update([
            'status' => PrintletOperation::SUCCEEDED,
            'printlet_resource_id' => $resourceId ? $resourceId($result) : null,
            'last_error_code' => null,
        ]);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function recordFor(Model $subject, string $operation, array $payload): PrintletOperation
    {
        $fingerprint = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        $existing = PrintletOperation::query()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->where('operation', $operation)
            ->where('status', PrintletOperation::PENDING)
            ->where('request_fingerprint', $fingerprint)
            ->latest('id')
            ->first();

        return $existing ?? PrintletOperation::create([
            'operation' => $operation,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'idempotency_key' => (string) Str::uuid(),
            'request_fingerprint' => $fingerprint,
        ]);
    }
}
