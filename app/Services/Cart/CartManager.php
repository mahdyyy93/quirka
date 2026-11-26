<?php

namespace App\Services\Cart;

use App\Contracts\CartDriverInterface;
use App\Models\Cart as CartModel;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Models\Variant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Coordinates guest (session) and authenticated (database) cart drivers
 * and merges session carts into persistent carts on login.
 */
class CartManager
{
    public function __construct(
        protected SessionCartDriver $sessionDriver,
        protected DatabaseCartDriver $databaseDriver
    ) {}

    public function driver(): CartDriverInterface
    {
        if (Auth::check() && Auth::user() instanceof User) {
            $user = Auth::user();

            if (! empty($this->sessionDriver->raw())) {
                $this->mergeSessionIntoDatabase($user);
            }

            return $this->databaseDriver->forUser($user);
        }

        return $this->sessionDriver;
    }

    /**
     * Move all guest session cart items into the user's persistent database cart.
     *
     * @return bool True when an existing non-empty database cart was merged with session items.
     */
    public function mergeSessionIntoDatabase(User $user): bool
    {
        $sessionLines = $this->sessionDriver->raw();

        if (empty($sessionLines)) {
            return false;
        }

        $mergedExistingCart = DB::transaction(function () use ($user, $sessionLines) {
            $cart = CartModel::query()->firstOrCreate(['user_id' => $user->id]);

            $hadExistingItems = $cart->items()
                ->whereHas('product', fn ($query) => $query->where('is_available', true))
                ->exists();

            $validProductIds = Product::query()
                ->whereIn('id', collect($sessionLines)->pluck('product_id')->unique())
                ->pluck('id')
                ->flip();

            $validVariantIds = Variant::query()
                ->whereIn('id', collect($sessionLines)->pluck('variant_id')->filter()->unique())
                ->pluck('product_id', 'id');

            foreach ($sessionLines as $line) {
                if (! $validProductIds->has($line['product_id'])) {
                    continue;
                }

                $variantId = ($line['variant_id'] && ($validVariantIds[$line['variant_id']] ?? null) === $line['product_id'])
                    ? $line['variant_id']
                    : null;
                $lineKey = CartHydrator::lineKey($line['product_id'], $variantId);

                $existing = CartItem::query()
                    ->where('cart_id', $cart->id)
                    ->where('line_key', $lineKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $existing->update([
                        'quantity' => CartHydrator::clampQuantity($existing->quantity + $line['quantity']),
                        'size' => $line['size'] ?? $existing->size,
                        'color' => $line['color'] ?? $existing->color,
                    ]);
                } else {
                    CartItem::query()->create([
                        'cart_id' => $cart->id,
                        'line_key' => $lineKey,
                        'product_id' => $line['product_id'],
                        'variant_id' => $variantId,
                        'quantity' => CartHydrator::clampQuantity($line['quantity']),
                        'size' => $line['size'],
                        'color' => $line['color'],
                    ]);
                }
            }

            return $hadExistingItems;
        });

        $this->sessionDriver->clear();

        return $mergedExistingCart;
    }
}
