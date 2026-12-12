<?php

namespace App\Services\Cart;

use App\Contracts\CartDriverInterface;
use App\Models\Cart as CartModel;
use App\Models\CartItem;
use App\Models\ListingVariant;
use App\Models\User;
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

            $hadExistingItems = $cart->items()->exists();

            $validVariantIds = ListingVariant::query()
                ->whereIn('id', collect($sessionLines)->pluck('listing_variant_id')->unique())
                ->pluck('id')
                ->flip();

            foreach ($sessionLines as $line) {
                if (! $validVariantIds->has($line['listing_variant_id'])) {
                    continue;
                }

                $lineKey = CartHydrator::lineKey($line['listing_variant_id'], $line['phone_model']);

                $existing = CartItem::query()
                    ->where('cart_id', $cart->id)
                    ->where('line_key', $lineKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $existing->update([
                        'quantity' => CartHydrator::clampQuantity($existing->quantity + $line['quantity']),
                    ]);
                } else {
                    CartItem::query()->create([
                        'cart_id' => $cart->id,
                        'line_key' => $lineKey,
                        'listing_variant_id' => $line['listing_variant_id'],
                        'quantity' => CartHydrator::clampQuantity($line['quantity']),
                        'phone_model' => $line['phone_model'],
                    ]);
                }
            }

            return $hadExistingItems;
        });

        $this->sessionDriver->clear();

        return $mergedExistingCart;
    }
}
