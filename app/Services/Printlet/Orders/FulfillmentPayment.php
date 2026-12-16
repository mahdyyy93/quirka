<?php

namespace App\Services\Printlet\Orders;

use App\Contracts\PrintletClient;
use App\Models\Order;
use App\Services\Printlet\Data\PrintletOrder;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\PrintletOperations;

/**
 * Pays Printlet for an order from the merchant wallet (createOrderPaymentSession, wallet).
 * Card payment is a manual, hosted flow in the Printlet dashboard and is never handled here.
 */
class FulfillmentPayment
{
    public function __construct(
        protected PrintletClient $client,
        protected PrintletOperations $operations,
        protected PrintletOrderStatusMapper $mapper,
    ) {}

    /**
     * @throws PrintletException
     */
    public function commitFromWallet(Order $order): Order
    {
        if (! $order->printlet_order_id || ! $order->printlet_resource_version) {
            throw new PrintletException('The order has not been submitted to Printlet yet.', errorCode: 'order_not_submitted');
        }

        if ($order->printlet_payment_status === 'committed') {
            return $order;
        }

        $session = $this->operations->run(
            $order,
            'createOrderPaymentSession',
            ['order' => $order->printlet_order_id, 'version' => $order->printlet_resource_version, 'method' => 'wallet'],
            fn (string $key) => $this->client->createOrderPaymentSession($key, $order->printlet_order_id, $order->printlet_resource_version, 'wallet'),
            fn (array $session) => $order->printlet_order_id,
        );

        return $this->mapper->apply($order, PrintletOrder::fromArray($session['order']));
    }
}
