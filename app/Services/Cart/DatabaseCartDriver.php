<?php

namespace App\Services\Cart;

use App\Contracts\CartDriverInterface;
use App\Models\Cart as CartModel;
use App\Models\CartItem;
use App\Models\ListingVariant;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Database-backed persistent cart driver scoped to an authenticated user.
 */
class DatabaseCartDriver implements CartDriverInterface
{
    public function __construct(
        protected CartHydrator $hydrator,
        protected ?User $user = null
    ) {}

    public function forUser(User $user): self
    {
        $clone = clone $this;
        $clone->user = $user;

        return $clone;
    }

    public function raw(): array
    {
        $cart = $this->existingCart();
        if (! $cart) {
            return [];
        }

        $lines = [];
        foreach ($cart->items()->orderBy('id')->get() as $item) {
            $lines[$item->line_key] = [
                'key' => $item->line_key,
                'listing_variant_id' => $item->listing_variant_id,
                'quantity' => CartHydrator::clampQuantity($item->quantity),
                'phone_model' => $item->phone_model,
            ];
        }

        return $lines;
    }

    public function count(): int
    {
        $cart = $this->existingCart();

        return $cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    public function add(ListingVariant $variant, int $quantity, ?string $phoneModel = null): array
    {
        $user = $this->resolveUser();
        $lineKey = CartHydrator::lineKey($variant->id, $phoneModel);

        $item = DB::transaction(function () use ($user, $variant, $lineKey, $quantity, $phoneModel) {
            $cart = CartModel::query()->firstOrCreate(['user_id' => $user->id]);

            $existing = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('line_key', $lineKey)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->update([
                    'quantity' => CartHydrator::clampQuantity($existing->quantity + $quantity),
                ]);

                return $existing->fresh();
            }

            return CartItem::query()->create([
                'cart_id' => $cart->id,
                'line_key' => $lineKey,
                'listing_variant_id' => $variant->id,
                'quantity' => CartHydrator::clampQuantity($quantity),
                'phone_model' => $phoneModel,
            ]);
        });

        return [
            'key' => $item->line_key,
            'listing_variant_id' => $item->listing_variant_id,
            'quantity' => $item->quantity,
            'phone_model' => $item->phone_model,
        ];
    }

    public function setQuantity(string $key, int $quantity): void
    {
        $cart = $this->existingCart();
        if (! $cart) {
            return;
        }

        $cart->items()
            ->where('line_key', $key)
            ->update(['quantity' => CartHydrator::clampQuantity($quantity)]);
    }

    public function remove(string $key): void
    {
        $cart = $this->existingCart();
        if (! $cart) {
            return;
        }

        $cart->items()->where('line_key', $key)->delete();
    }

    public function clear(): void
    {
        $cart = $this->existingCart();
        if (! $cart) {
            return;
        }

        $cart->items()->delete();
    }

    public function items(): Collection
    {
        return $this->hydrator->hydrate($this->raw());
    }

    protected function resolveUser(): User
    {
        $user = $this->user ?? Auth::user();

        if (! $user instanceof User) {
            throw new LogicException('DatabaseCartDriver requires an authenticated user.');
        }

        return $user;
    }

    protected function existingCart(): ?CartModel
    {
        return CartModel::query()
            ->where('user_id', $this->resolveUser()->id)
            ->first();
    }
}
