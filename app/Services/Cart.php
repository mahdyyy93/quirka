<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Variant;
use App\Services\Cart\CartHydrator;
use App\Services\Cart\CartManager;
use Illuminate\Support\Collection;

/**
 * Facade-style entry point for shopping cart operations.
 * Automatically delegates to session storage for guests and database storage for logged-in users.
 */
class Cart
{
    public static function lineKey(int $productId, ?int $variantId): string
    {
        return CartHydrator::lineKey($productId, $variantId);
    }

    /**
     * @return array<string, array{key: string, product_id: int, variant_id: ?int, quantity: int, size: ?string, color: ?string}>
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
     * @return array{key: string, product_id: int, variant_id: ?int, quantity: int, size: ?string, color: ?string}
     */
    public static function add(Product $product, ?Variant $variant, int $quantity, ?string $size = null, ?string $color = null): array
    {
        return app(CartManager::class)->driver()->add($product, $variant, $quantity, $size, $color);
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
