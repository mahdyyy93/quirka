<?php

namespace App\Services\Discounts;

use App\Models\DiscountCode;

/**
 * A code applied to a set of lines: the total off, and how much of each line's share comes out of the
 * artist's profit and how much out of Quirka's cut.
 */
final readonly class DiscountResult
{
    /**
     * @param  array<string, array{artist: float, platform: float}>  $allocations  line key => amounts
     */
    public function __construct(
        public DiscountCode $code,
        public float $total,
        public array $allocations,
    ) {}

    /**
     * @return array{artist: float, platform: float}
     */
    public function forLine(string $key): array
    {
        return $this->allocations[$key] ?? ['artist' => 0.00, 'platform' => 0.00];
    }
}
