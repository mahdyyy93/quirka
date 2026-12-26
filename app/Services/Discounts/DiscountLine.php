<?php

namespace App\Services\Discounts;

/**
 * One purchase line as the discount calculator sees it. Capacities are the most a discount may take from
 * this line: the artist's profit or Quirka's cut and fee, times the quantity.
 */
final readonly class DiscountLine
{
    public function __construct(
        public string $key,
        public ?int $artistId,
        public float $lineTotal,
        public float $artistCapacity,
        public float $platformCapacity,
    ) {}
}
