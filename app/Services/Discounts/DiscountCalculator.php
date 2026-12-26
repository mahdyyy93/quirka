<?php

namespace App\Services\Discounts;

use App\Models\DiscountCode;

/**
 * Works out what a code takes off a set of lines. Pure arithmetic in whole piastres (no database).
 *
 * - An artist code applies only to that artist's lines and comes out of the artist's profit; a platform
 *   code applies to every line and comes out of Quirka's cut and fixed fee.
 * - The total is split across eligible lines in proportion to their value, and each line's share is
 *   capped at what its funder earns on it, so a discount never reaches into print cost or shipping.
 * - Percent codes keep each line at its percentage (a capped line simply gives less). Fixed codes move what
 *   a capped line could not take onto lines that still have room.
 */
class DiscountCalculator
{
    /**
     * @param  list<DiscountLine>  $lines
     */
    public function calculate(DiscountCode $code, array $lines): DiscountResult
    {
        $eligible = array_values(array_filter(
            $lines,
            fn (DiscountLine $line): bool => ! $code->isArtistCode() || $line->artistId === $code->artist_id,
        ));

        $weights = [];
        $caps = [];
        foreach ($eligible as $line) {
            $weights[$line->key] = self::cents($line->lineTotal);
            $caps[$line->key] = max(0, self::cents($code->isArtistCode() ? $line->artistCapacity : $line->platformCapacity));
        }

        $eligibleCents = array_sum($weights);
        $target = $this->target($code, $eligibleCents);

        $shares = $target > 0
            ? $this->allocate($target, $weights, $caps, redistribute: $code->type === DiscountCode::TYPE_FIXED)
            : [];

        $allocations = [];
        foreach ($shares as $key => $share) {
            if ($share <= 0) {
                continue;
            }

            $amount = round($share / 100, 2);
            $allocations[$key] = $code->isArtistCode()
                ? ['artist' => $amount, 'platform' => 0.00]
                : ['artist' => 0.00, 'platform' => $amount];
        }

        return new DiscountResult($code, round(array_sum($shares) / 100, 2), $allocations);
    }

    /**
     * The most the code may take, in piastres, before per-line caps.
     */
    private function target(DiscountCode $code, int $eligibleCents): int
    {
        if ($eligibleCents <= 0) {
            return 0;
        }

        $target = $code->type === DiscountCode::TYPE_PERCENT
            ? intdiv($eligibleCents * self::cents((float) $code->value), 10000)
            : min(self::cents((float) $code->value), $eligibleCents);

        if ($code->max_discount !== null) {
            $target = min($target, self::cents((float) $code->max_discount));
        }

        return max(0, $target);
    }

    /**
     * Split `$target` by weight (largest remainder, so the parts add up exactly), cap each part, and
     * optionally hand what capped parts could not take to the parts that still have room.
     *
     * @param  array<string, int>  $weights
     * @param  array<string, int>  $caps
     * @return array<string, int>
     */
    private function allocate(int $target, array $weights, array $caps, bool $redistribute): array
    {
        $shares = array_fill_keys(array_keys($weights), 0);
        $remaining = $target;
        $open = array_filter($weights, fn (int $weight, string $key): bool => $weight > 0 && $caps[$key] > 0, ARRAY_FILTER_USE_BOTH);

        while ($remaining > 0 && $open !== []) {
            $parts = $this->split($remaining, $open);
            $given = 0;

            foreach ($parts as $key => $part) {
                $room = $caps[$key] - $shares[$key];
                $take = min($part, $room);
                $shares[$key] += $take;
                $given += $take;

                if ($shares[$key] >= $caps[$key]) {
                    unset($open[$key]);
                }
            }

            $remaining -= $given;

            if (! $redistribute || $given === 0) {
                break;
            }
        }

        return $shares;
    }

    /**
     * @param  array<string, int>  $weights
     * @return array<string, int>
     */
    private function split(int $amount, array $weights): array
    {
        $total = array_sum($weights);
        $parts = [];
        $remainders = [];

        foreach ($weights as $key => $weight) {
            $parts[$key] = intdiv($amount * $weight, $total);
            $remainders[$key] = ($amount * $weight) % $total;
        }

        arsort($remainders);
        $left = $amount - array_sum($parts);

        foreach (array_keys($remainders) as $key) {
            if ($left <= 0) {
                break;
            }

            $parts[$key]++;
            $left--;
        }

        return $parts;
    }

    private static function cents(float $amount): int
    {
        return (int) round($amount * 100);
    }
}
