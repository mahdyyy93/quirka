<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Mail\ArtistFirstSale;
use App\Mail\ArtistSalesSummary;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Tells artists about their sales. A sale counts once its order's payment is confirmed and it is not
 * cancelled. An artist's very first sale is emailed at once; later sales are collected into one daily
 * summary, sent only to artists with at least one new sale. `order_items.artist_notified_at` makes every
 * line reported exactly once.
 */
class ArtistSaleNotifier
{
    /** Payment statuses that make an order a confirmed sale. */
    public const CONFIRMED_PAYMENT_STATUSES = ['paid', 'verified'];

    /**
     * Send the first-sale email to every artist in this order who has never been told about a sale.
     */
    public function firstSale(Order $order): void
    {
        $artistIds = $order->items()->whereNotNull('artist_id')->distinct()->pluck('artist_id');

        foreach ($artistIds as $artistId) {
            $claimed = DB::transaction(function () use ($order, $artistId) {
                // Lock the artist so two orders confirmed at once can't both count as the first sale.
                $artist = User::whereKey($artistId)->lockForUpdate()->first();

                if (! $artist || OrderItem::where('artist_id', $artistId)->whereNotNull('artist_notified_at')->exists()) {
                    return null;
                }

                $items = $order->items()->where('artist_id', $artistId)->whereNull('artist_notified_at')->get();
                OrderItem::whereKey($items->modelKeys())->update(['artist_notified_at' => now()]);

                return [$artist, $items];
            });

            if ($claimed !== null) {
                [$artist, $items] = $claimed;
                $this->send($artist, fn () => new ArtistFirstSale($artist, $items->load('order')));
            }
        }
    }

    /**
     * Send one summary per artist of their confirmed sales not yet reported. Artists with none get nothing.
     *
     * @return int the number of summaries sent
     */
    public function dailySummaries(): int
    {
        $sent = 0;

        $artistIds = $this->pendingLines()->distinct()->pluck('artist_id');

        foreach ($artistIds as $artistId) {
            $items = DB::transaction(function () use ($artistId) {
                $items = $this->pendingLines()->where('artist_id', $artistId)->lockForUpdate()->get();

                if ($items->isEmpty()) {
                    return $items;
                }

                OrderItem::whereKey($items->modelKeys())->whereNull('artist_notified_at')->update(['artist_notified_at' => now()]);

                return $items;
            });

            $artist = User::whereKey($artistId)->first();

            if ($items->isNotEmpty() && $artist && $this->send($artist, fn () => new ArtistSalesSummary($artist, $items->load('order')))) {
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Confirmed, uncancelled sale lines the artist has not been told about yet.
     *
     * @return Builder<OrderItem>
     */
    private function pendingLines(): Builder
    {
        return OrderItem::query()
            ->whereNotNull('artist_id')
            ->whereNull('artist_notified_at')
            ->whereHas('order', fn ($query) => $query
                ->whereIn('payment_status', self::CONFIRMED_PAYMENT_STATUSES)
                ->where('status', '!=', OrderStatus::CANCELLED));
    }

    /**
     * @param  callable(): (ArtistFirstSale|ArtistSalesSummary)  $mailable
     */
    private function send(User $artist, callable $mailable): bool
    {
        if (blank($artist->email)) {
            return false;
        }

        Mail::to($artist->email)->queue($mailable());

        return true;
    }
}
