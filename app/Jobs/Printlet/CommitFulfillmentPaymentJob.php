<?php

namespace App\Jobs\Printlet;

use App\Models\Order;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\Orders\FulfillmentPayment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CommitFulfillmentPaymentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithPrintlet, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 6;

    public function __construct(public readonly int $orderId) {}

    public function handle(FulfillmentPayment $payment): void
    {
        $order = Order::find($this->orderId);

        if (! $order) {
            return;
        }

        try {
            $payment->commitFromWallet($order);
        } catch (PrintletException $e) {
            $this->handlePrintletFailure($e, fn (PrintletException $e) => $order->update([
                'submission_error' => 'Wallet payment to Printlet failed: '.$e->getMessage(),
            ]));
        }
    }
}
