<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One local attempt-set for a Printlet POST/PATCH, holding the Idempotency-Key so a retry after a
 * timeout reuses it.
 */
class PrintletOperation extends Model
{
    public const PENDING = 'pending';

    public const SUCCEEDED = 'succeeded';

    protected $fillable = [
        'operation',
        'subject_type',
        'subject_id',
        'idempotency_key',
        'request_fingerprint',
        'status',
        'printlet_resource_id',
        'attempts',
        'last_error_code',
        'last_request_id',
    ];

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
