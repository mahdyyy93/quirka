<?php

namespace App\Services\Cart;

use App\Contracts\CartDriverInterface;
use App\Models\Product;
use App\Models\Variant;
use Illuminate\Support\Collection;

/**
 * Shared cart line utilities: deterministic line keys, quantity clamping, and Eloquent hydration.
 */
class CartHydrator
{
    public static function lineKey(int $productId, ?int $variantId): string
    {
        return 'p'.$productId.'-v'.($variantId ?? 0);
    }

    public static function clampQuantity(int $quantity): int
    {
        return max(1, min(CartDriverInterface::MAX_QUANTITY, $quantity));
    }

    /**
     * Hydrate normalized cart lines with available Product and Variant models.
     *
     * @param  array<string, array{key: string, product_id: int, variant_id: ?int, quantity: int, size: ?string, color: ?string}>  $lines
     * @return Collection<int, array<string, mixed>>
     */
    public function hydrate(array $lines): Collection
    {
        if (empty($lines)) {
            return new Collection;
        }

        $products = Product::with(['variants', 'images'])
            ->whereIn('id', collect($lines)->pluck('product_id')->unique())
            ->where('is_available', true)
            ->get()
            ->keyBy('id');

        /** @var array<int, array<string, mixed>> $hydrated */
        $hydrated = [];

        foreach ($lines as $line) {
            $product = $products->get($line['product_id']);
            if (! $product instanceof Product) {
                continue;
            }

            $variant = $this->resolveVariant($product, $line);
            $unitPrice = (float) ($variant ? $variant->price : $product->price);

            $hydrated[] = [
                'key' => $line['key'],
                'product' => $product,
                'variant' => $variant,
                'quantity' => $line['quantity'],
                'unit_price' => $unitPrice,
                'line_total' => $unitPrice * $line['quantity'],
                'size' => $variant ? $variant->size : $line['size'],
                'color' => $variant ? $variant->color : $line['color'],
            ];
        }

        return new Collection($hydrated);
    }

    /**
     * Resolve variant by ID or fall back to matching size/color on the product.
     *
     * @param  array{key: string, product_id: int, variant_id: ?int, quantity: int, size: ?string, color: ?string}  $line
     */
    protected function resolveVariant(Product $product, array $line): ?Variant
    {
        if ($line['variant_id'] !== null) {
            $variant = $product->variants->firstWhere('id', $line['variant_id']);

            return $variant instanceof Variant ? $variant : null;
        }

        if ($line['size'] !== null) {
            foreach ($product->variants as $variant) {
                if (! $variant instanceof Variant) {
                    continue;
                }

                $match = strtolower($variant->size) === strtolower($line['size']);
                if ($match && ($line['color'] === null || strtolower($variant->color) === strtolower($line['color']))) {
                    return $variant;
                }
            }
        }

        return null;
    }
}
