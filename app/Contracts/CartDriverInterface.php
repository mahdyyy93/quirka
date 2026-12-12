<?php

namespace App\Contracts;

use App\Models\ListingVariant;
use Illuminate\Support\Collection;

interface CartDriverInterface
{
    public const MAX_QUANTITY = 99;

    /**
     * Raw normalized cart lines keyed by line key.
     *
     * @return array<string, array{key: string, listing_variant_id: int, quantity: int, phone_model: ?string}>
     */
    public function raw(): array;

    /**
     * Total quantity of items in the cart.
     */
    public function count(): int;

    /**
     * Add a listing variant line to the cart and return the updated normalized line.
     *
     * @return array{key: string, listing_variant_id: int, quantity: int, phone_model: ?string}
     */
    public function add(ListingVariant $variant, int $quantity, ?string $phoneModel = null): array;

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
     * Hydrated cart lines with listing, design and variant models.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function items(): Collection;
}
