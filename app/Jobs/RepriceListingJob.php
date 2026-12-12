<?php

namespace App\Jobs;

use App\Models\Listing;
use App\Services\Pricing\RepriceListing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RepriceListingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly int $listingId
    ) {}

    public function handle(RepriceListing $repricer): void
    {
        $listing = Listing::find($this->listingId);
        if ($listing) {
            $repricer->reprice($listing);
        }
    }
}
