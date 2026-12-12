<?php

namespace App\Observers;

use App\Jobs\RepriceAllListingsJob;
use App\Models\PricingSetting;

class PricingSettingObserver
{
    public function saved(PricingSetting $setting): void
    {
        RepriceAllListingsJob::dispatch();
    }
}
