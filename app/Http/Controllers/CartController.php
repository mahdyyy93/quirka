<?php

namespace App\Http\Controllers;

use App\Services\Cart;
use App\Services\Cart\PurchaseLine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $items = Cart::items();

        return view('cart', ['items' => $items, 'subtotal' => $items->sum('line_total')]);
    }

    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'listing_variant_id' => 'required|integer|exists:listing_variants,id',
            'quantity' => 'required|integer|min:1|max:99',
            'phone_model' => 'nullable|string|max:100',
        ]);

        $purchase = PurchaseLine::resolve((int) $validated['listing_variant_id'], $validated['phone_model'] ?? null);

        if (! $purchase->isValid()) {
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => $purchase->error], 422)
                : back()->with('error', $purchase->error);
        }

        $variant = $purchase->variant;
        $phoneModel = $purchase->phoneModel;
        $listing = $variant->listing;
        $product = $listing->catalogProduct;

        $line = Cart::add($variant, (int) $validated['quantity'], $phoneModel);
        $title = $listing->design->title.' — '.$product->name;

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "\"{$title}\" added to your cart.",
                'cartCount' => Cart::count(),
                'item' => [
                    'key' => $line['key'],
                    'title' => $title,
                    'slug' => $listing->slug,
                    'quantity' => $line['quantity'],
                    'variant_label' => $variant->catalogVariant->label,
                    'phone_model' => $line['phone_model'],
                    'unit_price' => (float) $variant->price,
                    'image_url' => $listing->design->imageUrl(),
                ],
            ]);
        }

        return back()->with('success', "\"{$title}\" added to your cart.");
    }

    public function update(Request $request, string $lineKey): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:99',
        ]);

        Cart::setQuantity($lineKey, (int) $validated['quantity']);

        return back()->with('success', 'Cart updated.');
    }

    public function remove(string $lineKey): RedirectResponse
    {
        Cart::remove($lineKey);

        return back()->with('success', 'Item removed from cart.');
    }
}
