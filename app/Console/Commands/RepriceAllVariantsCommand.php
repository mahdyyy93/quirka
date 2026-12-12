<?php

namespace App\Console\Commands;

use App\Models\Listing;
use App\Services\Pricing\RepriceListing;
use Illuminate\Console\Command;

class RepriceAllVariantsCommand extends Command
{
    protected $signature = 'pricing:reprice-all';

    protected $description = 'Reprice every listing from its variants\' print costs.';

    public function handle(RepriceListing $repricer): int
    {
        $listings = 0;
        $variants = 0;

        Listing::query()->chunkById(100, function ($chunk) use ($repricer, &$listings, &$variants) {
            foreach ($chunk as $listing) {
                $variants += $repricer->reprice($listing);
                $listings++;
            }
        });

        $this->info("Repricing complete! Updated {$variants} variants across {$listings} listings.");

        return self::SUCCESS;
    }
}
