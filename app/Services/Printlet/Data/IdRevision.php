<?php

namespace App\Services\Printlet\Data;

/**
 * Printlet IdRevision reference. Ids are opaque strings and are never derived locally.
 */
final readonly class IdRevision
{
    public function __construct(
        public string $id,
        public int $revision,
    ) {}

    /**
     * @return array{id: string, revision: int}
     */
    public function toArray(): array
    {
        return ['id' => $this->id, 'revision' => $this->revision];
    }
}
