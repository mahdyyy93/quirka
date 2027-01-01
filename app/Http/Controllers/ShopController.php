<?php

namespace App\Http\Controllers;

use App\Enums\ArtistApplicationStatus;
use App\Models\ArtistProfile;
use App\Models\CatalogProduct;
use App\Models\Design;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function index(Request $request): View
    {
        $withPricing = ['user.artistProfile', 'listings' => fn ($q) => $q->live(), 'listings.variants.catalogVariant'];

        $selectedProductId = $request->integer('product') ?: null;
        $search = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';

        $onSaleFeaturedFirst = Design::onSale()
            ->with($withPricing)
            ->orderByDesc('is_featured')
            ->orderByRaw('featured_order IS NULL, featured_order ASC')
            ->latest();

        $heroDesign = (clone $onSaleFeaturedFirst)->first();

        $designs = $onSaleFeaturedFirst
            ->when($selectedProductId, fn ($query) => $query->whereIn(
                'id',
                Listing::query()->live()->where('catalog_product_id', $selectedProductId)->select('design_id')
            ))
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->whereLike('title', "%{$search}%")
                ->orWhereLike('description', "%{$search}%")
                ->orWhereHas('user', fn ($user) => $user->whereLike('name', "%{$search}%"))
                ->orWhereIn('id', Listing::query()->live()
                    ->whereHas('catalogProduct', fn ($product) => $product->whereLike('name', "%{$search}%"))
                    ->select('design_id'))))
            ->paginate(12)
            ->withQueryString()
            ->fragment('collection-grid');

        $artists = User::whereIn('id', Design::onSale()->select('user_id'))
            ->withCount(['designs as works_count' => fn ($q) => $q->onSale()])
            ->with(['artistProfile', 'designs' => fn ($q) => $q->onSale()->latest()])
            ->orderByDesc('works_count')
            ->take(8)
            ->get();

        $productTypes = CatalogProduct::inStorefront()->orderBy('name')->get();

        return view('shop', compact('heroDesign', 'designs', 'artists', 'productTypes', 'selectedProductId', 'search'));
    }

    public function design(Design $design): View
    {
        abort_unless($design->isOnSale(), 404);

        $design->load([
            'user.artistProfile',
            'listings' => fn ($q) => $q->live(),
            'listings.catalogProduct',
            'listings.variants.catalogVariant',
            'listings.variants.preview',
        ]);

        abort_if($design->listings->isEmpty(), 404);

        return view('shop.design', compact('design'));
    }

    /**
     * An artist's public page, by handle (/artists/sara-adel) or, for older links, by user id, which
     * redirects permanently to the handle address once the artist has one.
     */
    public function artist(string $artist): View|RedirectResponse
    {
        $profile = ArtistProfile::with('user')->where('handle', $artist)->first();
        $user = $profile->user ?? (ctype_digit($artist) ? User::with('artistProfile')->find((int) $artist) : null);

        abort_unless($user && $user->isArtist(), 404);

        if (! $profile && $user->artistProfile) {
            return redirect()->to($user->publicProfileUrl(), 301);
        }

        $profile ??= $user->artistProfile;
        $profile?->setRelation('user', $user);
        $user->setRelation('artistProfile', $profile);

        $designs = $user->designs()
            ->onSale()
            ->with(['user', 'listings' => fn ($q) => $q->live(), 'listings.variants.catalogVariant'])
            ->latest()
            ->paginate(12);

        $application = $user->artistApplications()
            ->where('status', ArtistApplicationStatus::APPROVED)
            ->latest('reviewed_at')
            ->first();

        return view('shop.artist', ['artist' => $user, 'profile' => $profile, 'designs' => $designs, 'application' => $application]);
    }

    public function listing(Listing $listing): View
    {
        $listing->load(['design.user.artistProfile', 'catalogProduct', 'variants.catalogVariant', 'variants.preview']);

        abort_unless($listing->isLive(), 404);

        $siblings = $listing->design->listings()->live()->with('catalogProduct')->where('id', '!=', $listing->id)->get();

        $purchasableVariants = $listing->variants->filter->isPurchasable()->values();

        return view('shop.listing', compact('listing', 'siblings', 'purchasableVariants'));
    }
}
