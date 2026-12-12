<?php

namespace App\Services\Cart;

use App\Contracts\CartDriverInterface;
use App\Models\ListingVariant;
use Illuminate\Support\Collection;

/**
 * Session-backed cart driver used for guest shoppers.
 */
class SessionCartDriver implements CartDriverInterface
{
    public const SESSION_KEY = 'cart';

    public function __construct(
        protected CartHydrator $hydrator
    ) {}

    public function raw(): array
    {
        $lines = [];

        foreach (session()->get(self::SESSION_KEY, []) as $entry) {
            $variantId = (int) ($entry['listing_variant_id'] ?? 0);
            if ($variantId < 1) {
                continue;
            }

            $phoneModel = ! empty($entry['phone_model']) ? (string) $entry['phone_model'] : null;
            $lineKey = CartHydrator::lineKey($variantId, $phoneModel);

            $lines[$lineKey] = [
                'key' => $lineKey,
                'listing_variant_id' => $variantId,
                'quantity' => CartHydrator::clampQuantity((int) ($entry['quantity'] ?? 1)),
                'phone_model' => $phoneModel,
            ];
        }

        return $lines;
    }

    public function count(): int
    {
        return (int) collect($this->raw())->sum('quantity');
    }

    public function add(ListingVariant $variant, int $quantity, ?string $phoneModel = null): array
    {
        $lines = $this->raw();
        $key = CartHydrator::lineKey($variant->id, $phoneModel);
        $newQuantity = CartHydrator::clampQuantity(($lines[$key]['quantity'] ?? 0) + $quantity);

        $lines[$key] = [
            'key' => $key,
            'listing_variant_id' => $variant->id,
            'quantity' => $newQuantity,
            'phone_model' => $phoneModel,
        ];

        $this->store($lines);

        return $lines[$key];
    }

    public function setQuantity(string $key, int $quantity): void
    {
        $lines = $this->raw();

        if (isset($lines[$key])) {
            $lines[$key]['quantity'] = CartHydrator::clampQuantity($quantity);
            $this->store($lines);
        }
    }

    public function remove(string $key): void
    {
        $lines = $this->raw();
        unset($lines[$key]);
        $this->store($lines);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function items(): Collection
    {
        return $this->hydrator->hydrate($this->raw());
    }

    /**
     * @param  array<string, array{key: string, listing_variant_id: int, quantity: int, phone_model: ?string}>  $lines
     */
    protected function store(array $lines): void
    {
        session()->put(self::SESSION_KEY, array_map(
            fn (array $line) => collect($line)->except('key')->all(),
            $lines
        ));
    }
}
