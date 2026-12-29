<?php

namespace App\Observers;

use App\Enums\OrderStatus;
use App\Mail\OrderStatusUpdated;
use App\Models\Order;
use App\Services\Auth\EmailLogin;
use App\Services\Orders\ArtistSaleNotifier;
use App\Services\WalletService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderObserver
{
    /**
     * Handle the Order "created" event.
     * Triggers initial order confirmation email.
     */
    public function created(Order $order): void
    {
        $this->dispatchStatusEmail($order, 'confirmed');
    }

    /**
     * Handle the Order "updated" event.
     * Listens to changes in 'status' and 'payment_status' to dispatch milestone emails.
     */
    public function updated(Order $order): void
    {
        // 1. Payment Verification milestone (COD verified or Instapay confirmed)
        if ($order->wasChanged('payment_status') && in_array($order->payment_status, ['paid', 'verified'])) {
            $this->dispatchStatusEmail($order, 'payment_verified');

            try {
                app(ArtistSaleNotifier::class)->firstSale($order);
            } catch (\Throwable $e) {
                Log::error("OrderObserver: Failed notifying artists of Order #{$order->id}: ".$e->getMessage());
                report($e);
            }

            return;
        }

        // 2. Shipping milestone
        if ($order->wasChanged('status') && $order->status === OrderStatus::SHIPPED) {
            $this->dispatchStatusEmail($order, 'shipped');

            return;
        }

        // 3. Delivery milestone
        $statusValue = $order->status->value;
        if ($order->wasChanged('status') && in_array($statusValue, ['delivered', 'completed'])) {
            $this->dispatchStatusEmail($order, 'delivered');

            try {
                app(WalletService::class)->holdOrderEarnings($order);
            } catch (\Throwable $e) {
                Log::error("OrderObserver: Failed holding wallet earnings for Order #{$order->id}: ".$e->getMessage());
                report($e);
            }

            return;
        }

        // 4. Cancellation milestone
        if ($order->wasChanged('status') && $statusValue === 'cancelled') {
            try {
                app(WalletService::class)->cancelOrderEscrow($order);
            } catch (\Throwable $e) {
                Log::error("OrderObserver: Failed cancelling wallet escrow for Order #{$order->id}: ".$e->getMessage());
                report($e);
            }

            return;
        }
    }

    /**
     * Helper to load relationships and safely queue the mailable.
     */
    protected function dispatchStatusEmail(Order $order, string $statusKey): void
    {
        try {
            $order->loadMissing(['customer.user', 'items.listing']);

            $email = $order->customer->email ?? $order->customer->user?->email;

            if (empty($email)) {
                Log::warning("OrderObserver: No recipient email found for Order #{$order->id} ({$statusKey})");

                return;
            }

            // Accounts created at checkout have never signed in: give them a one-time sign-in link.
            $user = $order->customer?->user;
            $loginUrl = $statusKey === 'confirmed' && $user && ! $user->hasVerifiedEmail()
                ? app(EmailLogin::class)->linkFor($user)
                : null;

            Mail::to($email)->queue(new OrderStatusUpdated($order, $statusKey, $order->tracking_number, loginUrl: $loginUrl));

            Log::info("OrderObserver: Queued '{$statusKey}' email for Order #{$order->id} to {$email}");
        } catch (\Throwable $e) {
            Log::error("OrderObserver: Failed queuing '{$statusKey}' email for Order #{$order->id}: ".$e->getMessage());
        }
    }
}
