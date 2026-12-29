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

        $featuredDesigns = Design::featured()->with($withPricing)->take(8)->get();

        if ($featuredDesigns->isEmpty()) {
            $featuredDesigns = Design::onSale()->with($withPricing)->latest()->take(4)->get();
        }

        $selectedProductId = $request->integer('product') ?: null;

        $designs = Design::onSale()
            ->when($selectedProductId, fn ($query) => $query->whereIn(
                'id',
                Listing::query()->live()->where('catalog_product_id', $selectedProductId)->select('design_id')
            ))
            ->with($withPricing)
            ->orderByDesc('is_featured')
            ->orderByRaw('featured_order IS NULL, featured_order ASC')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $artists = User::whereIn('id', Design::onSale()->select('user_id'))
            ->withCount(['designs as works_count' => fn ($q) => $q->onSale()])
            ->with(['artistProfile', 'designs' => fn ($q) => $q->onSale()->latest()])
            ->orderByDesc('works_count')
            ->take(8)
            ->get();

        $productTypes = CatalogProduct::sellable()
            ->whereIn('id', Listing::query()->live()->select('catalog_product_id'))
            ->orderBy('name')
            ->get();

        return view('shop', compact('designs', 'featuredDesigns', 'artists', 'productTypes', 'selectedProductId'));
    }

    public function design(Design $design): View
    {
        abort_unless($design->isOnSale(), 404);

        $design->load([
            'user.artistProfile',
            'listings' => fn ($q) => $q->live(),
            'listings.catalogProduct',
            'listings.variants.catalogVariant',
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
