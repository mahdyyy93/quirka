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
     * The resource family: the spec's resource.type (artwork, preview, order, catalog_entity, installation),
     * with catalog_entity reported as "catalog". Falls back to the part of the event type before the first dot.
     */
    public function kind(): string
    {
        $type = $this->resource['type'] ?? null;
        $kind = is_string($type) && $type !== '' ? strtolower($type) : strtolower(explode('.', $this->type)[0]);

        return $kind === 'catalog_entity' ? 'catalog' : $kind;
    }

    public function resourceId(): ?string
    {
        $id = $this->resource['id'] ?? null;

        return is_scalar($id) ? (string) $id : null;
    }
}
