<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PENDING = 'pending';
    case PENDING_PAYMENT = 'pending_payment';
    case PENDING_VERIFICATION = 'pending_verification';
    case PROCESSING = 'processing';
    case IN_PRODUCTION = 'in_production';
    case SHIPPED = 'shipped';
    case DELIVERED = 'delivered';
    case COMPLETED = 'completed';
    case ON_HOLD = 'on_hold';
    case CANCELLED = 'cancelled';

    /**
     * Whether an order can move from this status to `$target`. Fulfillment only moves forward; an order can
     * be put on hold from any open status, cancelled until it is delivered, and cancelled or completed
     * orders are final.
     */
    public function canMoveTo(self $target): bool
    {
        if (in_array($this, [self::CANCELLED, self::COMPLETED], true)) {
            return false;
        }

        if ($target === self::CANCELLED) {
            return $this !== self::DELIVERED;
        }

        if ($target === self::ON_HOLD) {
            return true;
        }

        return $target->progress() > $this->progress();
    }

    /**
     * Position along the fulfillment path (pending → completed).
     */
    private function progress(): int
    {
        return match ($this) {
            self::PENDING => 0,
            self::PENDING_PAYMENT, self::PENDING_VERIFICATION, self::ON_HOLD => 1,
            self::PROCESSING => 2,
            self::IN_PRODUCTION => 3,
            self::SHIPPED => 4,
            self::DELIVERED => 5,
            self::COMPLETED => 6,
            self::CANCELLED => -1,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending',
            self::PENDING_PAYMENT => 'Pending Payment',
            self::PENDING_VERIFICATION => 'Pending Verification',
            self::PROCESSING => 'Processing',
            self::IN_PRODUCTION => 'In Production',
            self::SHIPPED => 'Shipped',
            self::DELIVERED => 'Delivered',
            self::COMPLETED => 'Completed',
            self::ON_HOLD => 'On Hold',
            self::CANCELLED => 'Cancelled',
        };
    }
}
