<?php

namespace App\Contracts;

use App\Services\Printlet\Data\Artwork;
use App\Services\Printlet\Data\ArtworkUploadIntent;
use App\Services\Printlet\Data\CursorPage;
use App\Services\Printlet\Data\Preview;
use App\Services\Printlet\Data\PrintletOrder;
use App\Services\Printlet\Data\Quote;
use App\Services\Printlet\Exceptions\PrintletException;

/**
 * Seam to Printlet API Integration v1. One method per OpenAPI operationId.
 *
 * Domain code depends on this interface only. Every POST/PATCH takes the Idempotency-Key from the caller so
 * a retry of the same operation can reuse it; implementations never generate keys themselves.
 *
 * @throws PrintletException on any failure
 */
interface PrintletClient
{
    /**
     * listCatalogCountries
     *
     * @return array<int, array<string, mixed>>
     */
    public function listCatalogCountries(): array;

    /**
     * listCatalogProducts
     *
     * @return CursorPage<array<string, mixed>>
     */
    public function listCatalogProducts(?string $countryId = null, ?string $query = null, ?string $after = null, int $limit = 50): CursorPage;

    /**
     * getCatalogProduct
     *
     * @return array<string, mixed>
     */
    public function getCatalogProduct(string $productId, ?string $countryId = null): array;

    /**
     * listCatalogChanges
     *
     * @return CursorPage<array<string, mixed>>
     */
    public function listCatalogChanges(?string $after = null, int $limit = 50): CursorPage;

    /**
     * listCatalogShippingMethods
     *
     * @return array<int, array<string, mixed>>
     */
    public function listCatalogShippingMethods(string $countryId, ?string $cityId = null): array;

    /** createArtworkUploadIntent */
    public function createArtworkUploadIntent(string $idempotencyKey, string $merchantArtworkId, string $mimeType, ?string $fileName = null): ArtworkUploadIntent;

    /** completeArtworkUploadIntent */
    public function completeArtworkUploadIntent(string $idempotencyKey, string $uploadIntentId): Artwork;

    /** createArtwork (remote HTTPS ingestion) */
    public function createArtwork(string $idempotencyKey, string $merchantArtworkId, string $remoteUrl, ?string $fileName = null, int $wait = 0): Artwork;

    /** getArtwork */
    public function getArtwork(string $artworkId): Artwork;

    /**
     * createPreview
     *
     * @param  array<string, mixed>  $configuration  Printlet Configuration object.
     */
    public function createPreview(string $idempotencyKey, string $countryId, array $configuration, int $wait = 0): Preview;

    /** getPreview */
    public function getPreview(string $previewId): Preview;

    /**
     * createQuote
     *
     * @param  array<string, mixed>  $payload  merchant_quote_id, market, items, shipping.
     */
    public function createQuote(string $idempotencyKey, array $payload): Quote;

    /** getQuote */
    public function getQuote(string $quoteId): Quote;

    /**
     * createOrder
     *
     * @param  array<string, mixed>  $payload  merchant_order_id, quote_id, end_customer_payment, ...
     */
    public function createOrder(string $idempotencyKey, array $payload): PrintletOrder;

    /** getOrder */
    public function getOrder(string $orderId): PrintletOrder;

    /** setCodVerification */
    public function setCodVerification(string $idempotencyKey, string $orderId, string $status, ?string $reference = null): PrintletOrder;

    /**
     * createOrderPaymentSession (If-Match carries the order resource_version)
     *
     * @return array<string, mixed>
     */
    public function createOrderPaymentSession(string $idempotencyKey, string $orderId, int $resourceVersion, string $paymentMethod, ?string $returnUrl = null): array;

    /** cancelOrder */
    public function cancelOrder(string $idempotencyKey, string $orderId): PrintletOrder;

    /**
     * listEvents
     *
     * @return CursorPage<array<string, mixed>>
     */
    public function listEvents(?string $after = null, int $limit = 50): CursorPage;

    /**
     * getWalletBalances
     *
     * @return array<string, mixed>
     */
    public function getWalletBalances(): array;
}
