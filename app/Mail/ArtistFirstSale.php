<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent the moment an artist's very first sale is confirmed.
 */
class ArtistFirstSale extends ArtistSalesMail
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: '🎉 Your first sale on Quirka!');
    }

    protected function markdownView(): string
    {
        return 'emails.artist-first-sale';
    }
}
