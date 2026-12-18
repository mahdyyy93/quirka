<?php

namespace App\Services\Cart;

use App\Models\ListingVariant;

/**
 * Checks that a listing variant (and phone model, for products that need one) can be bought right now.
 * Shared by "Add to bag" and "Order now".
 */
class PurchaseLine
{
    public function __construct(
        public readonly ?ListingVariant $variant,
        public readonly ?string $phoneModel,
        public readonly ?string $error,
    ) {}

    public static function resolve(int $listingVariantId, ?string $phoneModel): self
    {
        $variant = ListingVariant::with(['catalogVariant', 'listing.design', 'listing.catalogProduct'])->find($listingVariantId);

        if (! $variant || ! $variant->isPurchasable() || ! $variant->listing->isLive()) {
            return new self(null, null, 'This item is no longer available.');
        }

        $product = $variant->listing->catalogProduct;

        if (! $product->requires_phone_model) {
            return new self($variant, null, null);
        }

        if (empty($phoneModel) || ! in_array($phoneModel, $product->phone_models ?? [], true)) {
            return new self($variant, null, 'Please choose a supported phone model.');
        }

        return new self($variant, $phoneModel, null);
    }

    public function isValid(): bool
    {
        return $this->error === null;
    }
}
