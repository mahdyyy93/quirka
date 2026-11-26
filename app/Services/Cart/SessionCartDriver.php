<?php

namespace App\Services\Cart;

use App\Contracts\CartDriverInterface;
use App\Models\Product;
use App\Models\Variant;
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

        foreach (session()->get(self::SESSION_KEY, []) as $key => $entry) {
            $productId = (int) ($entry['product_id'] ?? $key);
            $variantId = ! empty($entry['variant_id']) ? (int) $entry['variant_id'] : null;
            $lineKey = CartHydrator::lineKey($productId, $variantId);

            $lines[$lineKey] = [
                'key' => $lineKey,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => CartHydrator::clampQuantity((int) ($entry['quantity'] ?? 1)),
                'size' => $entry['size'] ?? null,
                'color' => $entry['color'] ?? null,
            ];
        }

        return $lines;
    }

    public function count(): int
    {
        return (int) collect($this->raw())->sum('quantity');
    }

    public function add(Product $product, ?Variant $variant, int $quantity, ?string $size = null, ?string $color = null): array
    {
        $lines = $this->raw();
        $key = CartHydrator::lineKey($product->id, $variant?->id);
        $newQuantity = CartHydrator::clampQuantity(($lines[$key]['quantity'] ?? 0) + $quantity);

        $lines[$key] = [
            'key' => $key,
            'product_id' => $product->id,
            'variant_id' => $variant?->id,
            'quantity' => $newQuantity,
            'size' => $variant ? $variant->size : $size,
            'color' => $variant ? $variant->color : $color,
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
     * @param  array<string, array{key: string, product_id: int, variant_id: ?int, quantity: int, size: ?string, color: ?string}>  $lines
     */
    protected function store(array $lines): void
    {
        session()->put(self::SESSION_KEY, array_map(
            fn (array $line) => collect($line)->except('key')->all(),
            $lines
        ));
    }
}
