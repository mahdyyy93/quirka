<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Envelope;

/**
 * The daily summary of an artist's confirmed sales since the last one. Only sent when there is at least one.
 */
class ArtistSalesSummary extends ArtistSalesMail
{
    public function envelope(): Envelope
    {
        $count = $this->salesCount();

        return new Envelope(
            subject: sprintf('You made %d %s today: %s EGP earned', $count, $count === 1 ? 'sale' : 'sales', number_format($this->totalEarnings(), 2)),
        );
    }

    protected function markdownView(): string
    {
        return 'emails.artist-sales-summary';
    }
}
