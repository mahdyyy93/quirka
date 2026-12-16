<?php

namespace App\Services\Printlet\Orders;

use App\Enums\OrderStatus;
use App\Enums\PrintletStatus;
use App\Models\Order;
use App\Services\Printlet\Data\PrintletOrder;

/**
 * The single place where a Printlet order resource updates a local Order. Local status only moves
 * forward through fulfillment; `payment_status` (customer payment) is never derived from Printlet.
 */
class PrintletOrderStatusMapper
{
    /** Local progress along the fulfillment path. Anything not listed never overrides. */
    private const RANK = [
        'pending' => 0,
        'pending_payment' => 1,
        'pending_verification' => 1,
        'on_hold' => 1,
        'processing' => 2,
        'in_production' => 3,
        'shipped' => 4,
        'delivered' => 5,
        'completed' => 6,
    ];

    /** Printlet status → local status it implies (null: bookkeeping only). */
    private const TARGET = [
        'accepted' => OrderStatus::PROCESSING,
        'in_production' => OrderStatus::IN_PRODUCTION,
        'shipped' => OrderStatus::SHIPPED,
        'delivered' => OrderStatus::DELIVERED,
        'cancelled' => OrderStatus::CANCELLED,
        'refunded' => OrderStatus::CANCELLED,
        'failed' => OrderStatus::ON_HOLD,
    ];

    public function apply(Order $order, PrintletOrder $remote): Order
    {
        $updates = [
            'printlet_order_id' => $remote->id,
            'printlet_resource_version' => $remote->resourceVersion,
            'printlet_payment_status' => $remote->paymentStatus,
            'printlet_status' => PrintletStatus::tryFrom($remote->status) ?? $order->printlet_status,
        ];

        $target = self::TARGET[$remote->status] ?? null;

        if ($target !== null && $this->canMove($order->status, $target)) {
            $updates['status'] = $target;
        }

        $order->update($updates);

        return $order;
    }

    public function canMove(OrderStatus $current, OrderStatus $target): bool
    {
        if (in_array($current, [OrderStatus::CANCELLED, OrderStatus::COMPLETED], true)) {
            return false;
        }

        if ($target === OrderStatus::CANCELLED) {
            return ! in_array($current, [OrderStatus::DELIVERED], true);
        }

        if ($target === OrderStatus::ON_HOLD) {
            return true;
        }

        return (self::RANK[$target->value] ?? -1) > (self::RANK[$current->value] ?? -1);
    }
}
