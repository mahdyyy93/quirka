<?php

namespace App\Services\Printlet;

use App\Contracts\PrintletClient;
use App\Services\Printlet\Data\Artwork;
use App\Services\Printlet\Data\ArtworkUploadIntent;
use App\Services\Printlet\Data\CursorPage;
use App\Services\Printlet\Data\Preview;
use App\Services\Printlet\Data\PrintletOrder;
use App\Services\Printlet\Data\Quote;
use App\Services\Printlet\Exceptions\PrintletAuthenticationException;
use App\Services\Printlet\Exceptions\PrintletException;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Printlet API Integration v1 over HTTP. Request and response shapes follow the OpenAPI contract
 * (operationIds are named on each method). Failures surface as redacted PrintletExceptions: no
 * request body, header or key is ever included.
 */
class HttpPrintletClient implements PrintletClient
{
    public function __construct(protected PrintletConfig $config) {}

    /** listCatalogCountries */
    public function listCatalogCountries(): array
    {
        return $this->get('/catalog/countries')['data'] ?? [];
    }

    /** listCatalogProducts */
    public function listCatalogProducts(?string $countryId = null, ?string $query = null, ?string $after = null, int $limit = 50): CursorPage
    {
        return $this->page($this->get('/catalog/products', [
            'country_id' => $countryId,
            'q' => $query,
            'after' => $after,
            'limit' => $limit,
        ]), ['catalog_revision']);
    }

    /** getCatalogProduct */
    public function getCatalogProduct(string $productId, ?string $countryId = null): array
    {
        return $this->get('/catalog/products/'.rawurlencode($productId), ['country_id' => $countryId]);
    }

    /** listCatalogChanges */
    public function listCatalogChanges(?string $after = null, int $limit = 50): CursorPage
    {
        return $this->page($this->get('/catalog/changes', ['after' => $after, 'limit' => $limit]));
    }

    /** listCatalogShippingMethods */
    public function listCatalogShippingMethods(string $countryId, ?string $cityId = null): array
    {
        return $this->get('/catalog/shipping-methods', ['country_id' => $countryId, 'city_id' => $cityId])['data'] ?? [];
    }

    /** createArtworkUploadIntent */
    public function createArtworkUploadIntent(string $idempotencyKey, string $merchantArtworkId, string $mimeType, ?string $fileName = null): ArtworkUploadIntent
    {
        return ArtworkUploadIntent::fromArray($this->post('/artwork-upload-intents', array_filter([
            'merchant_artwork_id' => $merchantArtworkId,
            'mime_type' => $mimeType,
            'file_name' => $fileName,
            'rights_attested' => true,
        ], fn ($value) => $value !== null), $idempotencyKey));
    }

    /** completeArtworkUploadIntent */
    public function completeArtworkUploadIntent(string $idempotencyKey, string $uploadIntentId): Artwork
    {
        return $this->checked(Artwork::fromArray($this->post('/artwork-upload-intents/'.rawurlencode($uploadIntentId).'/complete', null, $idempotencyKey)));
    }

    /** createArtwork */
    public function createArtwork(string $idempotencyKey, string $merchantArtworkId, string $remoteUrl, ?string $fileName = null, int $wait = 0): Artwork
    {
        return $this->checked(Artwork::fromArray($this->post('/artworks', array_filter([
            'source' => ['type' => 'remote_url', 'url' => $remoteUrl],
            'merchant_artwork_id' => $merchantArtworkId,
            'file_name' => $fileName,
            'wait' => $wait ?: null,
            'rights_attested' => true,
        ], fn ($value) => $value !== null), $idempotencyKey)));
    }

    /** getArtwork */
    public function getArtwork(string $artworkId): Artwork
    {
        return $this->checked(Artwork::fromArray($this->get('/artworks/'.rawurlencode($artworkId))));
    }

    /** createPreview */
    public function createPreview(string $idempotencyKey, string $countryId, array $configuration, int $wait = 0): Preview
    {
        return $this->checked(Preview::fromArray($this->post('/previews', array_filter([
            'country_id' => $countryId,
            'configuration' => $configuration,
            'wait' => $wait ?: null,
        ], fn ($value) => $value !== null), $idempotencyKey)));
    }

    /** getPreview */
    public function getPreview(string $previewId): Preview
    {
        return $this->checked(Preview::fromArray($this->get('/previews/'.rawurlencode($previewId))));
    }

    /** createQuote */
    public function createQuote(string $idempotencyKey, array $payload): Quote
    {
        return Quote::fromArray($this->post('/quotes', $payload, $idempotencyKey));
    }

    /** getQuote */
    public function getQuote(string $quoteId): Quote
    {
        return Quote::fromArray($this->get('/quotes/'.rawurlencode($quoteId)));
    }

    /** createOrder */
    public function createOrder(string $idempotencyKey, array $payload): PrintletOrder
    {
        return $this->checked(PrintletOrder::fromArray($this->post('/orders', $payload, $idempotencyKey)));
    }

    /** getOrder */
    public function getOrder(string $orderId): PrintletOrder
    {
        return $this->checked(PrintletOrder::fromArray($this->get('/orders/'.rawurlencode($orderId))));
    }

    /** setCodVerification */
    public function setCodVerification(string $idempotencyKey, string $orderId, string $status, ?string $reference = null): PrintletOrder
    {
        return $this->checked(PrintletOrder::fromArray($this->post(
            '/orders/'.rawurlencode($orderId).'/cod-verification',
            array_filter(['status' => $status, 'reference' => $reference], fn ($value) => $value !== null),
            $idempotencyKey,
        )));
    }

    /** createOrderPaymentSession */
    public function createOrderPaymentSession(string $idempotencyKey, string $orderId, int $resourceVersion, string $paymentMethod, ?string $returnUrl = null): array
    {
        return $this->post(
            '/orders/'.rawurlencode($orderId).'/payment-session',
            array_filter(['payment_method' => $paymentMethod, 'return_url' => $returnUrl], fn ($value) => $value !== null),
            $idempotencyKey,
            ['If-Match' => (string) $resourceVersion],
        );
    }

    /** cancelOrder */
    public function cancelOrder(string $idempotencyKey, string $orderId): PrintletOrder
    {
        return $this->checked(PrintletOrder::fromArray($this->post('/orders/'.rawurlencode($orderId).'/cancel', null, $idempotencyKey)));
    }

    /** listEvents */
    public function listEvents(?string $after = null, int $limit = 50): CursorPage
    {
        return $this->page($this->get('/events', ['after' => $after, 'limit' => $limit]));
    }

    /** getWalletBalances */
    public function getWalletBalances(): array
    {
        return $this->get('/wallet');
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function get(string $path, array $query = []): array
    {
        return $this->send(fn (PendingRequest $request) => $request->get($path, array_filter($query, fn ($value) => $value !== null)));
    }

    /**
     * @param  array<string, mixed>|null  $body
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     */
    protected function post(string $path, ?array $body, string $idempotencyKey, array $headers = []): array
    {
        return $this->send(fn (PendingRequest $request) => $request
            ->withHeaders(array_merge($headers, ['Idempotency-Key' => $idempotencyKey]))
            ->post($path, $body ?? []));
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     * @return array<string, mixed>
     */
    protected function send(callable $call): array
    {
        $request = Http::baseUrl($this->config->baseUrl)
            ->withToken($this->config->bearerToken())
            ->acceptJson()
            ->asJson()
            ->connectTimeout($this->config->connectTimeout)
            ->timeout($this->config->timeout);

        try {
            $response = $call($request);
        } catch (ConnectionException $e) {
            throw new PrintletException('Printlet is unreachable.', errorCode: 'connection_failed', retryable: true);
        }

        if ($response->successful()) {
            return $response->json() ?? [];
        }

        throw $this->exceptionFrom($response);
    }

    /**
     * Build a redacted exception from the documented ErrorResponse (error.code, message, request_id, retryable).
     *
     * Printlet: retry only when error.retryable is true. A 429 is always retried once its window resets
     * (error.details.reset_at, or Retry-After). A 5xx without an ErrorResponse body (e.g. from a proxy)
     * carries no retryable flag and is treated as transient.
     */
    protected function exceptionFrom(Response $response): PrintletException
    {
        $error = $response->json('error');
        $error = is_array($error) ? $error : [];
        $details = is_array($error['details'] ?? null) ? $error['details'] : [];

        $status = $response->status();

        $retryable = match (true) {
            $status === 429 => true,
            array_key_exists('retryable', $error) => (bool) $error['retryable'],
            default => $status >= 500,
        };

        $arguments = [
            (string) ($error['message'] ?? 'Printlet request failed.'),
            $status,
            isset($error['code']) ? (string) $error['code'] : null,
            $error['request_id'] ?? $response->header('Request-Id') ?: null,
            $retryable,
            $details,
            $this->retryDelaySeconds($response, $details),
        ];

        return $status === 401
            ? new PrintletAuthenticationException(...array_replace($arguments, [4 => false]))
            : new PrintletException(...$arguments);
    }

    /**
     * Seconds to wait before retrying: until error.details.reset_at (ISO-8601) when given, else Retry-After.
     *
     * @param  array<string, mixed>  $details
     */
    protected function retryDelaySeconds(Response $response, array $details): ?int
    {
        $retryAfter = $response->header('Retry-After');
        $delay = is_numeric($retryAfter) ? max(1, (int) $retryAfter) : null;

        if (is_string($details['reset_at'] ?? null)) {
            try {
                $untilReset = (int) ceil(now()->diffInSeconds(Carbon::parse($details['reset_at']), false));
                $delay = max($delay ?? 1, $untilReset, 1);
            } catch (InvalidFormatException) {
                // Fall back to Retry-After.
            }
        }

        return $delay;
    }

    /**
     * @param  array<string, mixed>  $response
     * @param  list<string>  $extraKeys
     * @return CursorPage<array<string, mixed>>
     */
    protected function page(array $response, array $extraKeys = []): CursorPage
    {
        return new CursorPage(
            data: $response['data'] ?? [],
            nextCursor: $response['next_cursor'] ?? null,
            hasMore: (bool) ($response['has_more'] ?? false),
            extra: array_intersect_key($response, array_flip($extraKeys)),
        );
    }

    /**
     * Test and live data are isolated; a response from the other environment is a hard error.
     *
     * @template T of object
     *
     * @param  T  $resource
     * @return T
     */
    protected function checked(object $resource): object
    {
        $environment = $resource->environment ?? null;

        if ($environment !== null && $environment !== $this->config->environment()) {
            throw new PrintletException('Printlet returned a resource from a different environment.', errorCode: 'environment_mismatch');
        }

        return $resource;
    }
}
