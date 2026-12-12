<?php

namespace App\Observers;

use App\Jobs\RepriceListingJob;
use App\Models\ArtistPricingProfile;
use App\Models\Listing;

class ArtistPricingProfileObserver
{
    public function saved(ArtistPricingProfile $profile): void
    {
        // Listings with their own override do not depend on the artist's profile.
        Listing::query()
            ->whereHas('design', fn ($query) => $query->where('user_id', $profile->user_id))
            ->where(fn ($query) => $query->whereNull('artist_min_profit')->orWhereNull('artist_max_profit'))
            ->pluck('id')
            ->each(fn (int $id) => RepriceListingJob::dispatch($id));
    }
}
