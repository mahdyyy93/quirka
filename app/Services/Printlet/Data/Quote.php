<?php

namespace App\Services\Printlet\Data;

final readonly class Quote
{
    public function __construct(
        public string $id,
        public string $status,
        public Money $total,
        public ?Money $shipping,
        public string $expiresAt,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['id'],
            (string) $data['status'],
            Money::fromArray($data['total']),
            isset($data['shipping']) ? Money::fromArray($data['shipping']) : null,
            (string) $data['expires_at'],
        );
    }

    /**
     * Cost of the items alone, in piastres (total minus shipping).
     */
    public function itemsCostMinorUnits(): int
    {
        return $this->total->minorUnits - ($this->shipping instanceof Money ? $this->shipping->minorUnits : 0);
    }
}
