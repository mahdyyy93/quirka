<?php

namespace Tests\Unit\Discounts;

use App\Models\DiscountCode;
use App\Services\Discounts\DiscountCalculator;
use App\Services\Discounts\DiscountLine;
use PHPUnit\Framework\TestCase;

class DiscountCalculatorTest extends TestCase
{
    private const ARTIST = 7;

    private const OTHER_ARTIST = 8;

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function code(array $attributes): DiscountCode
    {
        return (new DiscountCode)->forceFill(array_merge(['artist_id' => null, 'max_discount' => null], $attributes));
    }

    private function line(string $key, float $total, float $artistCapacity = 1000, float $platformCapacity = 1000, int $artistId = self::ARTIST): DiscountLine
    {
        return new DiscountLine($key, $artistId, $total, $artistCapacity, $platformCapacity);
    }

    public function test_a_platform_percent_code_takes_its_percentage_of_every_line_from_quirkas_cut(): void
    {
        $result = (new DiscountCalculator)->calculate(
            $this->code(['type' => 'percent', 'value' => 10]),
            [$this->line('a', 200), $this->line('b', 100, artistId: self::OTHER_ARTIST)],
        );

        $this->assertEquals(30.00, $result->total);
        $this->assertSame(['artist' => 0.00, 'platform' => 20.00], $result->forLine('a'));
        $this->assertSame(['artist' => 0.00, 'platform' => 10.00], $result->forLine('b'));
    }

    public function test_an_artist_code_only_discounts_that_artists_lines_and_comes_out_of_their_profit(): void
    {
        $result = (new DiscountCalculator)->calculate(
            $this->code(['type' => 'percent', 'value' => 20, 'artist_id' => self::ARTIST]),
            [$this->line('mine', 150), $this->line('theirs', 300, artistId: self::OTHER_ARTIST)],
        );

        $this->assertEquals(30.00, $result->total);
        $this->assertSame(['artist' => 30.00, 'platform' => 0.00], $result->forLine('mine'));
        $this->assertSame(['artist' => 0.00, 'platform' => 0.00], $result->forLine('theirs'));
    }

    public function test_a_line_never_gives_more_than_its_funder_earns_on_it(): void
    {
        $result = (new DiscountCalculator)->calculate(
            $this->code(['type' => 'percent', 'value' => 50, 'artist_id' => self::ARTIST]),
            [$this->line('a', 155, artistCapacity: 25)],
        );

        $this->assertEquals(25.00, $result->total);
        $this->assertSame(['artist' => 25.00, 'platform' => 0.00], $result->forLine('a'));
    }

    public function test_a_percent_code_does_not_move_a_capped_lines_excess_onto_other_lines(): void
    {
        $result = (new DiscountCalculator)->calculate(
            $this->code(['type' => 'percent', 'value' => 20]),
            [$this->line('capped', 100, platformCapacity: 5), $this->line('open', 100)],
        );

        $this->assertEquals(25.00, $result->total);
        $this->assertSame(5.00, $result->forLine('capped')['platform']);
        $this->assertSame(20.00, $result->forLine('open')['platform']);
    }

    public function test_a_fixed_code_moves_what_a_capped_line_cannot_take_onto_lines_with_room(): void
    {
        $result = (new DiscountCalculator)->calculate(
            $this->code(['type' => 'fixed', 'value' => 60]),
            [$this->line('capped', 100, platformCapacity: 10), $this->line('open', 100)],
        );

        $this->assertEquals(60.00, $result->total);
        $this->assertSame(10.00, $result->forLine('capped')['platform']);
        $this->assertSame(50.00, $result->forLine('open')['platform']);
    }

    public function test_a_fixed_code_is_limited_by_what_all_lines_can_give(): void
    {
        $result = (new DiscountCalculator)->calculate(
            $this->code(['type' => 'fixed', 'value' => 100]),
            [$this->line('a', 100, platformCapacity: 15), $this->line('b', 100, platformCapacity: 20)],
        );

        $this->assertEquals(35.00, $result->total);
    }

    public function test_split_shares_add_up_to_the_exact_total(): void
    {
        $result = (new DiscountCalculator)->calculate(
            $this->code(['type' => 'fixed', 'value' => 100]),
            [$this->line('a', 50), $this->line('b', 50), $this->line('c', 50)],
        );

        $shares = array_map(fn (array $share): float => $share['platform'], $result->allocations);

        $this->assertEquals(100.00, $result->total);
        $this->assertEqualsWithDelta(100.00, array_sum($shares), 0.0001);
        $this->assertEqualsCanonicalizing([33.34, 33.33, 33.33], array_values($shares));
    }

    public function test_max_discount_caps_the_total(): void
    {
        $result = (new DiscountCalculator)->calculate(
            $this->code(['type' => 'percent', 'value' => 50, 'max_discount' => 40]),
            [$this->line('a', 300)],
        );

        $this->assertEquals(40.00, $result->total);
    }

    public function test_an_artist_code_with_none_of_their_items_takes_nothing(): void
    {
        $result = (new DiscountCalculator)->calculate(
            $this->code(['type' => 'fixed', 'value' => 20, 'artist_id' => self::ARTIST]),
            [$this->line('theirs', 300, artistId: self::OTHER_ARTIST)],
        );

        $this->assertEquals(0.00, $result->total);
        $this->assertSame([], $result->allocations);
    }
}
