<?php

namespace App\Http\Controllers;

use App\Models\CatalogProduct;
use App\Models\Design;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(Request $request): View
    {
        $withPricing = ['user', 'listings' => fn ($q) => $q->live(), 'listings.variants.catalogVariant'];

        $featuredDesigns = Design::featured()->with($withPricing)->take(8)->get();

        if ($featuredDesigns->isEmpty()) {
            $featuredDesigns = Design::onSale()->with($withPricing)->latest()->take(4)->get();
        }

        $selectedProductId = $request->integer('product') ?: null;

        $designs = Design::onSale()
            ->when($selectedProductId, fn ($query) => $query->whereHas(
                'listings',
                fn ($q) => $q->live()->where('catalog_product_id', $selectedProductId)
            ))
            ->with($withPricing)
            ->orderByDesc('is_featured')
            ->orderByRaw('featured_order IS NULL, featured_order ASC')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $artists = User::whereHas('designs', fn ($q) => $q->onSale())
            ->withCount(['designs as works_count' => fn ($q) => $q->onSale()])
            ->with(['designs' => fn ($q) => $q->onSale()->latest()])
            ->orderByDesc('works_count')
            ->take(8)
            ->get();

        $productTypes = CatalogProduct::sellable()
            ->whereHas('listings', fn ($q) => $q->live())
            ->orderBy('name')
            ->get();

        return view('shop', compact('designs', 'featuredDesigns', 'artists', 'productTypes', 'selectedProductId'));
    }

    public function design(Design $design): View
    {
        abort_unless($design->isApproved(), 404);

        $design->load([
            'user',
            'listings' => fn ($q) => $q->live(),
            'listings.catalogProduct',
            'listings.variants.catalogVariant',
        ]);

        abort_if($design->listings->isEmpty(), 404);

        return view('shop.design', compact('design'));
    }

    public function listing(Listing $listing): View
    {
        $listing->load(['design.user', 'catalogProduct', 'variants.catalogVariant', 'variants.preview']);

        abort_unless($listing->isLive(), 404);

        $siblings = $listing->design->listings()->live()->with('catalogProduct')->where('id', '!=', $listing->id)->get();

        $purchasableVariants = $listing->variants->filter->isPurchasable()->values();

        return view('shop.listing', compact('listing', 'siblings', 'purchasableVariants'));
    }
}
