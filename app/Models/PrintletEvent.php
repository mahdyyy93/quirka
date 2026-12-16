<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A Printlet event persisted before it is acted on (webhook or GET /events), unique by event id.
 */
/**
 * @property array<string, mixed>|null $resource
 */
class PrintletEvent extends Model
{
    public const SOURCE_WEBHOOK = 'webhook';

    public const SOURCE_POLL = 'poll';

    protected $fillable = [
        'event_id',
        'type',
        'environment',
        'occurred_at',
        'resource',
        'source',
        'processed_at',
        'attempts',
        'error',
    ];

    protected function casts(): array
    {
        return [
            'resource' => 'array',
            'occurred_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    /**
     * The resource family, from the part of the event type before the first dot (e.g. "order").
     */
    public function kind(): string
    {
        return strtolower(explode('.', $this->type)[0]);
    }

    public function resourceId(): ?string
    {
        $id = $this->resource['id'] ?? null;

        return is_scalar($id) ? (string) $id : null;
    }
}
