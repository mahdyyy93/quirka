<?php

namespace App\Services;

use App\Models\ListingVariant;
use App\Services\Cart\CartHydrator;
use App\Services\Cart\CartManager;
use Illuminate\Support\Collection;

/**
 * Facade-style entry point for shopping cart operations.
 * Automatically delegates to session storage for guests and database storage for logged-in users.
 */
class Cart
{
    public static function lineKey(int $listingVariantId, ?string $phoneModel = null): string
    {
        return CartHydrator::lineKey($listingVariantId, $phoneModel);
    }

    /**
     * @return array<string, array{key: string, listing_variant_id: int, quantity: int, phone_model: ?string}>
     */
    public static function raw(): array
    {
        return app(CartManager::class)->driver()->raw();
    }

    public static function count(): int
    {
        return app(CartManager::class)->driver()->count();
    }

    /**
     * @return array{key: string, listing_variant_id: int, quantity: int, phone_model: ?string}
     */
    public static function add(ListingVariant $variant, int $quantity, ?string $phoneModel = null): array
    {
        return app(CartManager::class)->driver()->add($variant, $quantity, $phoneModel);
    }

    public static function setQuantity(string $key, int $quantity): void
    {
        app(CartManager::class)->driver()->setQuantity($key, $quantity);
    }

    public static function remove(string $key): void
    {
        app(CartManager::class)->driver()->remove($key);
    }

    public static function clear(): void
    {
        app(CartManager::class)->driver()->clear();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public static function items(): Collection
    {
        return app(CartManager::class)->driver()->items();
    }
}
