<?php

namespace App\Services\Printlet\Data;

use InvalidArgumentException;

/**
 * Printlet Money schema (`amount` as "123.45", `currency` as ISO code) held as integer piastres.
 */
final readonly class Money
{
    public function __construct(
        public int $minorUnits,
        public string $currency,
    ) {}

    /**
     * @param  array{amount: string, currency: string}  $data
     */
    public static function fromArray(array $data): self
    {
        if (! preg_match('/^-?[0-9]+\.[0-9]{2}$/', $data['amount'])) {
            throw new InvalidArgumentException('Invalid Printlet money amount.');
        }

        return new self((int) round(((float) $data['amount']) * 100), (string) $data['currency']);
    }

    public function toAmountString(): string
    {
        return number_format($this->minorUnits / 100, 2, '.', '');
    }
}
