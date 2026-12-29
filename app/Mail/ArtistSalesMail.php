<?php

namespace App\Mail;

use App\Models\OrderItem;
use App\Models\PricingSetting;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Queue\SerializesModels;

/**
 * An email telling an artist about their sold lines. It never names the buyer: only the city an order ships to.
 */
abstract class ArtistSalesMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, OrderItem>  $items  the artist's lines, with their orders loaded
     */
    public function __construct(
        public readonly User $artist,
        public readonly Collection $items,
    ) {}

    abstract protected function markdownView(): string;

    public function content(): Content
    {
        $this->items->loadMissing('order');

        return new Content(
            markdown: $this->markdownView(),
            with: [
                'artist' => $this->artist,
                'lines' => $this->items->map(fn (OrderItem $item) => [
                    'title' => $item->displayName(),
                    'variant' => $item->customizations['variant_label'] ?? null,
                    'quantity' => (int) $item->quantity,
                    'earnings' => $item->artistEarnings(),
                    'city' => $item->order?->recipient['city_name'] ?? null,
                ])->values()->all(),
                'totalEarnings' => $this->totalEarnings(),
                'salesCount' => $this->salesCount(),
                'referredCount' => $this->items->filter(fn (OrderItem $item) => $item->order?->referred_by_user_id === $this->artist->id)
                    ->pluck('order_id')->unique()->count(),
                'referralLink' => route('shop.artist', $this->artist).'?ref='.$this->artist->referralCode(),
                'walletUrl' => route('artist.wallet'),
                'holdingDays' => (int) (PricingSetting::current()->payout_holding_days ?? 14),
            ],
        );
    }

    protected function totalEarnings(): float
    {
        return round($this->items->sum(fn (OrderItem $item) => $item->artistEarnings()), 2);
    }

    /**
     * Units sold across the lines.
     */
    protected function salesCount(): int
    {
        return (int) $this->items->sum('quantity');
    }
}
