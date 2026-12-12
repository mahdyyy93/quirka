<?php

namespace App\Services\Printlet\Data;

/**
 * One page of a cursor-paginated Printlet list (`data`, `next_cursor`, `has_more`).
 *
 * @template-covariant T
 */
final readonly class CursorPage
{
    /**
     * @param  array<int, T>  $data
     * @param  array<string, mixed>  $extra  Operation-specific fields such as `catalog_revision`.
     */
    public function __construct(
        public array $data,
        public ?string $nextCursor,
        public bool $hasMore,
        public array $extra = [],
    ) {}
}
