<?php

namespace Tests\Support;

use App\Services\Printlet\Data\Artwork;
use App\Services\Printlet\Data\CursorPage;
use App\Services\Printlet\Data\Preview;
use App\Services\Printlet\Data\PrintletOrder;
use App\Services\Printlet\Data\Quote;

/**
 * Records every call as [operation, arguments] and answers from per-operation handlers.
 */
class RecordingPrintletClient extends FakePrintletClient
{
    /** @var list<array{0: string, 1: array<int, mixed>}> */
    public array $calls = [];

    /** @var array<string, callable> */
    public array $handlers = [];

    public function on(string $operation, callable $handler): static
    {
        $this->handlers[$operation] = $handler;

        return $this;
    }

    /**
     * @return list<array<int, mixed>>
     */
    public function callsTo(string $operation): array
    {
        return array_values(array_map(fn ($call) => $call[1], array_filter($this->calls, fn ($call) => $call[0] === $operation)));
    }

    protected function respond(string $operation, array $arguments): mixed
    {
        $this->calls[] = [$operation, $arguments];

        return isset($this->handlers[$operation])
            ? ($this->handlers[$operation])(...$arguments)
            : parent::{$operation}(...$arguments);
    }

    public function createQuote(string $idempotencyKey, array $payload): Quote
    {
        return $this->respond(__FUNCTION__, func_get_args());
    }

    public function createOrder(string $idempotencyKey, array $payload): PrintletOrder
    {
        return $this->respond(__FUNCTION__, func_get_args());
    }

    public function getOrder(string $orderId): PrintletOrder
    {
        return $this->respond(__FUNCTION__, func_get_args());
    }

    public function setCodVerification(string $idempotencyKey, string $orderId, string $status, ?string $reference = null): PrintletOrder
    {
        return $this->respond(__FUNCTION__, func_get_args());
    }

    public function createOrderPaymentSession(string $idempotencyKey, string $orderId, int $resourceVersion, string $paymentMethod, ?string $returnUrl = null): array
    {
        return $this->respond(__FUNCTION__, func_get_args());
    }

    public function cancelOrder(string $idempotencyKey, string $orderId): PrintletOrder
    {
        return $this->respond(__FUNCTION__, func_get_args());
    }

    public function getArtwork(string $artworkId): Artwork
    {
        return $this->respond(__FUNCTION__, func_get_args());
    }

    public function createPreview(string $idempotencyKey, string $countryId, array $configuration, int $wait = 0): Preview
    {
        return $this->respond(__FUNCTION__, func_get_args());
    }

    public function getPreview(string $previewId): Preview
    {
        return $this->respond(__FUNCTION__, func_get_args());
    }

    public function listEvents(?string $after = null, int $limit = 50): CursorPage
    {
        return $this->respond(__FUNCTION__, func_get_args());
    }
}
