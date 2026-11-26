<?php

namespace App\Contracts;

use App\Models\Product;
use App\Models\Variant;
use Illuminate\Support\Collection;

interface CartDriverInterface
{
    public const MAX_QUANTITY = 99;

    /**
     * Raw normalized cart lines keyed by line key.
     *
     * @return array<string, array{key: string, product_id: int, variant_id: ?int, quantity: int, size: ?string, color: ?string}>
     */
    public function raw(): array;

    /**
     * Total quantity of items in the cart.
     */
    public function count(): int;

    /**
     * Add a product/variant line to the cart and return the updated normalized line.
     *
     * @return array{key: string, product_id: int, variant_id: ?int, quantity: int, size: ?string, color: ?string}
     */
    public function add(Product $product, ?Variant $variant, int $quantity, ?string $size = null, ?string $color = null): array;

    /**
     * Update the quantity for an existing cart line.
     */
    public function setQuantity(string $key, int $quantity): void;

    /**
     * Remove a cart line by its line key.
     */
    public function remove(string $key): void;

    /**
     * Remove all items from the cart.
     */
    public function clear(): void;

    /**
     * Hydrated cart lines with Product and Variant models.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function items(): Collection;
}
