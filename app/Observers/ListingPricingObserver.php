<?php

namespace App\Observers;

use App\Jobs\RepriceListingJob;
use App\Models\Listing;

class ListingPricingObserver
{
    public function updated(Listing $listing): void
    {
        if ($listing->wasChanged(['artist_min_profit', 'artist_max_profit'])) {
            RepriceListingJob::dispatch($listing->id);
        }
    }
}
