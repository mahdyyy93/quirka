<?php

namespace App\Jobs\Printlet;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\Orders\CodVerifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Confirms a cash-on-delivery order with Printlet once it is submitted, when the customer proved the
 * phone with a WhatsApp code. Orders without a verified phone still wait for an admin.
 */
class VerifyCodOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithPrintlet, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 6;

    public function __construct(public readonly int $orderId) {}

    public function handle(CodVerifier $verifier): void
    {
        $order = Order::find($this->orderId);

        if (! $order
            || $order->payment_method !== 'cod'
            || $order->phone_verified_at === null
            || $order->printlet_order_id === null
            || $order->payment_status === 'verified'
            || $order->status === OrderStatus::CANCELLED) {
            return;
        }

        try {
            $verifier->verify($order, 'whatsapp-'.$order->merchant_order_id);
        } catch (PrintletException $e) {
            $this->handlePrintletFailure($e, fn (PrintletException $e) => $order->update([
                'submission_error' => 'Automatic COD verification failed ['.($e->errorCode ?? 'error').']: '.$e->getMessage().' Verify it manually.',
            ]));
        }
    }
}
