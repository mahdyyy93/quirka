<?php

namespace App\Services\Printlet\Data;

final readonly class PrintletOrder
{
    public function __construct(
        public string $id,
        public string $merchantOrderId,
        public string $status,
        public string $paymentStatus,
        public string $environment,
        public int $resourceVersion,
        public ?Money $printletTotal = null,
        public ?string $dashboardPaymentUrl = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['id'],
            (string) $data['merchant_order_id'],
            (string) $data['status'],
            (string) $data['payment_status'],
            (string) $data['environment'],
            (int) $data['resource_version'],
            isset($data['printlet_total']) ? Money::fromArray($data['printlet_total']) : null,
            $data['dashboard_payment_url'] ?? null,
        );
    }
}
