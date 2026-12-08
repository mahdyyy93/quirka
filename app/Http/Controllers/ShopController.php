<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(): View
    {
        $featuredProducts = Product::featured()
            ->with(['images', 'user'])
            ->take(8)
            ->get();

        if ($featuredProducts->isEmpty()) {
            $featuredProducts = Product::where('is_available', true)
                ->with(['images', 'user'])
                ->latest()
                ->take(4)
                ->get();
        }

        // Featured works lead the listing, then everything else newest-first.
        $products = Product::where('is_available', true)
            ->with(['stockLevels', 'images', 'variants'])
            ->orderByDesc('is_featured')
            ->orderByRaw('featured_order IS NULL, featured_order ASC')
            ->latest()
            ->paginate(12);

        // Artists with at least one live work; the view shows up to three thumbnails each.
        $artists = User::whereHas('products', fn ($q) => $q->where('is_available', true))
            ->withCount(['products as works_count' => fn ($q) => $q->where('is_available', true)])
            ->with(['products' => fn ($q) => $q->where('is_available', true)->latest()->with('images')])
            ->orderByDesc('works_count')
            ->take(8)
            ->get();

        // Placeholder until product types come from Printlet integrations.
        $productTypes = [
            ['name' => 'Framed prints', 'available' => true],
            ['name' => 'Posters', 'available' => false],
            ['name' => 'Canvas', 'available' => false],
            ['name' => 'Mugs', 'available' => false],
            ['name' => 'Tote bags', 'available' => false],
            ['name' => 'T-shirts', 'available' => false],
        ];

        return view('shop', compact('products', 'featuredProducts', 'artists', 'productTypes'));
    }

    public function show(Product $product): View
    {
        if (! $product->is_available) {
            abort(404, 'Product not found or unavailable.');
        }

        $product->load([
            'images',
            'variants',
            'user',
            'stockLevels',
        ]);

        // Related or recommended products
        $relatedProducts = Product::where('is_available', true)
            ->where('id', '!=', $product->id)
            ->with(['images', 'variants'])
            ->inRandomOrder()
            ->take(4)
            ->get();

        return view('products.show', compact('product', 'relatedProducts'));
    }
}
