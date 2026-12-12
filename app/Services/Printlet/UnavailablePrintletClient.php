<?php

namespace App\Services\Printlet;

use App\Contracts\PrintletClient;
use App\Services\Printlet\Data\Artwork;
use App\Services\Printlet\Data\ArtworkUploadIntent;
use App\Services\Printlet\Data\CursorPage;
use App\Services\Printlet\Data\Preview;
use App\Services\Printlet\Data\PrintletOrder;
use App\Services\Printlet\Data\Quote;
use App\Services\Printlet\Exceptions\PrintletException;

/**
 * Bound until the HTTP integration ships. Fails loudly rather than faking Printlet behaviour.
 */
class UnavailablePrintletClient implements PrintletClient
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listCatalogCountries(): array
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    /**
     * @return CursorPage<array<string, mixed>>
     */
    public function listCatalogProducts(?string $countryId = null, ?string $query = null, ?string $after = null, int $limit = 50): CursorPage
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    /**
     * @return array<string, mixed>
     */
    public function getCatalogProduct(string $productId, ?string $countryId = null): array
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    /**
     * @return CursorPage<array<string, mixed>>
     */
    public function listCatalogChanges(?string $after = null, int $limit = 50): CursorPage
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listCatalogShippingMethods(string $countryId, ?string $cityId = null): array
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    public function createArtworkUploadIntent(string $idempotencyKey, string $merchantArtworkId, string $mimeType, ?string $fileName = null): ArtworkUploadIntent
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    public function completeArtworkUploadIntent(string $idempotencyKey, string $uploadIntentId): Artwork
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    public function createArtwork(string $idempotencyKey, string $merchantArtworkId, string $remoteUrl, ?string $fileName = null, int $wait = 0): Artwork
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    public function getArtwork(string $artworkId): Artwork
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    public function createPreview(string $idempotencyKey, string $countryId, array $configuration, int $wait = 0): Preview
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    public function getPreview(string $previewId): Preview
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    public function createQuote(string $idempotencyKey, array $payload): Quote
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    public function getQuote(string $quoteId): Quote
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    public function createOrder(string $idempotencyKey, array $payload): PrintletOrder
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    public function getOrder(string $orderId): PrintletOrder
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    public function setCodVerification(string $idempotencyKey, string $orderId, string $status, ?string $reference = null): PrintletOrder
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    /**
     * @return array<string, mixed>
     */
    public function createOrderPaymentSession(string $idempotencyKey, string $orderId, int $resourceVersion, string $paymentMethod, ?string $returnUrl = null): array
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    public function cancelOrder(string $idempotencyKey, string $orderId): PrintletOrder
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    /**
     * @return CursorPage<array<string, mixed>>
     */
    public function listEvents(?string $after = null, int $limit = 50): CursorPage
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }

    /**
     * @return array<string, mixed>
     */
    public function getWalletBalances(): array
    {
        throw PrintletException::notEnabled(__FUNCTION__);
    }
}
