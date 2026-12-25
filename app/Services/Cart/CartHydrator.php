<?php

namespace App\Services\Cart;

use App\Contracts\CartDriverInterface;
use App\Models\ListingVariant;
use Illuminate\Support\Collection;

/**
 * Shared cart line utilities: deterministic line keys, quantity clamping, and Eloquent hydration.
 */
class CartHydrator
{
    public static function lineKey(int $listingVariantId, ?string $phoneModel = null): string
    {
        $key = 'lv'.$listingVariantId;

        if ($phoneModel !== null && $phoneModel !== '') {
            $key .= '-pm'.substr(md5($phoneModel), 0, 8);
        }

        return $key;
    }

    public static function clampQuantity(int $quantity): int
    {
        return max(1, min(CartDriverInterface::MAX_QUANTITY, $quantity));
    }

    /**
     * Hydrate normalized cart lines with purchasable listing variants. Lines whose listing is no
     * longer live (design unapproved, product disabled, variant retired) are dropped.
     *
     * @param  array<string, array{key: string, listing_variant_id: int, quantity: int, phone_model: ?string}>  $lines
     * @return Collection<int, array<string, mixed>>
     */
    public function hydrate(array $lines): Collection
    {
        if (empty($lines)) {
            return new Collection;
        }

        $variants = ListingVariant::with(['catalogVariant', 'listing.design', 'listing.catalogProduct'])
            ->whereIn('id', collect($lines)->pluck('listing_variant_id')->unique())
            ->get()
            ->keyBy('id');

        /** @var array<int, array<string, mixed>> $hydrated */
        $hydrated = [];

        foreach ($lines as $line) {
            $variant = $variants->get($line['listing_variant_id']);
            if (! $variant instanceof ListingVariant || ! $variant->isPurchasable()) {
                continue;
            }

            $listing = $variant->listing;
            if (! $listing->is_active || $listing->print_check_error !== null || ! $listing->design->isOnSale() || ! $listing->design->isFulfillable() || ! $listing->catalogProduct->isSellable()) {
                continue;
            }

            $unitPrice = (float) $variant->price;

            $hydrated[] = [
                'key' => $line['key'],
                'listing' => $listing,
                'design' => $listing->design,
                'catalog_product' => $listing->catalogProduct,
                'variant' => $variant,
                'quantity' => $line['quantity'],
                'phone_model' => $line['phone_model'],
                'unit_price' => $unitPrice,
                'line_total' => $unitPrice * $line['quantity'],
                'title' => $listing->design->title.' — '.$listing->catalogProduct->name,
                'variant_label' => $variant->catalogVariant->label,
            ];
        }

        return new Collection($hydrated);
    }
}
