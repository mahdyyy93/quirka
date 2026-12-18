<?php

namespace App\Services\Printlet\Orders;

use App\Contracts\PrintletClient;
use App\Enums\OrderStatus;
use App\Jobs\Printlet\CommitFulfillmentPaymentJob;
use App\Models\FulfillmentSetting;
use App\Models\Order;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\PrintletOperations;

/**
 * Confirms a submitted cash-on-delivery order with Printlet (setCodVerification) and moves it on to
 * processing. Used by admins (phone call) and automatically for orders placed from a WhatsApp-verified phone.
 */
class CodVerifier
{
    public function __construct(
        private readonly PrintletClient $printlet,
        private readonly PrintletOperations $operations,
        private readonly PrintletOrderStatusMapper $mapper,
    ) {}

    /**
     * @throws PrintletException
     */
    public function verify(Order $order, string $reference): void
    {
        $remote = $this->operations->run(
            $order,
            'setCodVerification',
            ['order' => $order->printlet_order_id, 'status' => 'verified', 'reference' => $reference],
            fn (string $key) => $this->printlet->setCodVerification($key, (string) $order->printlet_order_id, 'verified', $reference),
            fn ($remote) => $remote->id,
        );

        $order->update(['cod_reference' => $reference, 'payment_status' => 'verified']);
        $this->mapper->apply($order, $remote);

        if ($order->status === OrderStatus::PENDING_VERIFICATION) {
            $order->update(['status' => OrderStatus::PROCESSING]);
        }

        if (FulfillmentSetting::current()->auto_commit_cod) {
            CommitFulfillmentPaymentJob::dispatch($order->id);
        }
    }
}
