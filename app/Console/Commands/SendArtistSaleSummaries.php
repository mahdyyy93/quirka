<?php

namespace App\Console\Commands;

use App\Services\Orders\ArtistSaleNotifier;
use Illuminate\Console\Command;

class SendArtistSaleSummaries extends Command
{
    protected $signature = 'artists:send-sale-summaries';

    protected $description = 'Email each artist a summary of their confirmed sales since the last one (only artists with new sales).';

    public function handle(ArtistSaleNotifier $notifier): int
    {
        $sent = $notifier->dailySummaries();

        $this->info("Sent {$sent} artist sale ".($sent === 1 ? 'summary.' : 'summaries.'));

        return self::SUCCESS;
    }
}
