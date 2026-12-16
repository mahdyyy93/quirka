<?php

namespace Tests\Feature\Printlet;

use App\Models\Design;
use App\Models\PrintletOperation;
use App\Services\Printlet\Exceptions\PrintletAuthenticationException;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\HttpPrintletClient;
use App\Services\Printlet\PrintletConfig;
use App\Services\Printlet\PrintletOperations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HttpPrintletClientTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://printlet.test/api/integrations/v1';

    private function client(string $key = 'prnt_test_secretkey', bool $allowLive = false): HttpPrintletClient
    {
        return new HttpPrintletClient(new PrintletConfig(self::BASE, $key, allowLive: $allowLive));
    }

    private function artwork(array $overrides = []): array
    {
        return array_merge(['id' => 'art_1', 'revision' => 1, 'status' => 'processing', 'environment' => 'test', 'created_at' => '2026-12-13T10:00:00Z'], $overrides);
    }

    public function test_every_request_carries_the_bearer_key_and_post_carries_the_idempotency_key(): void
    {
        Http::fake(['*' => Http::response($this->artwork(), 202)]);

        $this->client()->getArtwork('art_1');
        $this->client()->completeArtworkUploadIntent('11111111-1111-1111-1111-111111111111', 'intent_1');

        Http::assertSent(fn (Request $r) => $r->method() === 'GET'
            && $r->url() === self::BASE.'/artworks/art_1'
            && $r->header('Authorization')[0] === 'Bearer prnt_test_secretkey'
            && ! $r->hasHeader('Idempotency-Key'));

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === self::BASE.'/artwork-upload-intents/intent_1/complete'
            && $r->header('Idempotency-Key')[0] === '11111111-1111-1111-1111-111111111111');
    }

    public function test_invalid_or_revoked_key_raises_a_non_retryable_authentication_exception_without_leaking_the_key(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'unauthorized', 'message' => 'Invalid API key.', 'request_id' => 'req_1', 'retryable' => false]], 401)]);

        try {
            $this->client()->getArtwork('art_1');
            $this->fail('Expected exception');
        } catch (PrintletAuthenticationException $e) {
            $this->assertFalse($e->retryable);
            $this->assertSame('unauthorized', $e->errorCode);
            $this->assertSame('req_1', $e->requestId);
            $this->assertStringNotContainsString('prnt_test_secretkey', $e->getMessage());
        }
    }

    public function test_documented_error_response_is_parsed(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'validation_failed', 'message' => 'Bad quote.', 'request_id' => 'req_9', 'retryable' => false, 'details' => ['field' => 'items']]], 422)]);

        try {
            $this->client()->createQuote('key-12345678', ['items' => []]);
            $this->fail('Expected exception');
        } catch (PrintletException $e) {
            $this->assertSame(422, $e->httpStatus);
            $this->assertSame('validation_failed', $e->errorCode);
            $this->assertSame(['field' => 'items'], $e->details);
            $this->assertFalse($e->retryable);
        }
    }

    public function test_rate_limit_and_server_errors_are_retryable_and_honour_retry_after(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'rate_limited', 'message' => 'Slow down.']], 429, ['Retry-After' => '7'])]);

        try {
            $this->client()->listEvents();
            $this->fail('Expected exception');
        } catch (PrintletException $e) {
            $this->assertTrue($e->retryable);
            $this->assertSame(7, $e->retryAfterSeconds);
        }

        Http::fake(['*' => Http::response('Bad gateway', 502)]);
        try {
            $this->client()->listEvents();
            $this->fail('Expected exception');
        } catch (PrintletException $e) {
            $this->assertTrue($e->retryable);
        }
    }

    public function test_rate_limit_waits_until_the_documented_reset_at(): void
    {
        $this->freezeSecond();
        Http::fake(['*' => Http::response(
            ['error' => ['code' => 'rate_limited', 'message' => 'Slow down.', 'request_id' => 'req_2', 'retryable' => false, 'details' => ['reset_at' => now()->addSeconds(42)->toIso8601String()]]],
            429,
            ['Retry-After' => '5'],
        )]);

        try {
            $this->client()->listEvents();
            $this->fail('Expected exception');
        } catch (PrintletException $e) {
            $this->assertTrue($e->retryable);
            $this->assertSame(42, $e->retryAfterSeconds);
        }
    }

    public function test_server_errors_are_retried_only_when_printlet_marks_them_retryable(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'internal', 'message' => 'Boom.', 'request_id' => 'req_3', 'retryable' => false]], 500)]);

        try {
            $this->client()->listEvents();
            $this->fail('Expected exception');
        } catch (PrintletException $e) {
            $this->assertFalse($e->retryable);
        }
    }

    public function test_connection_failures_are_retryable(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));

        try {
            $this->client()->getWalletBalances();
            $this->fail('Expected exception');
        } catch (PrintletException $e) {
            $this->assertTrue($e->retryable);
            $this->assertSame('connection_failed', $e->errorCode);
        }
    }

    public function test_cursor_pagination_fields_are_exposed(): void
    {
        Http::fake(['*' => Http::response(['data' => [['id' => 'p1']], 'next_cursor' => 'c2', 'has_more' => true, 'catalog_revision' => 'r5'])]);

        $page = $this->client()->listCatalogProducts('country-1', after: 'c1', limit: 100);

        $this->assertSame([['id' => 'p1']], $page->data);
        $this->assertSame('c2', $page->nextCursor);
        $this->assertTrue($page->hasMore);
        $this->assertSame('r5', $page->extra['catalog_revision']);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'country_id=country-1') && str_contains($r->url(), 'after=c1') && str_contains($r->url(), 'limit=100'));
    }

    public function test_responses_from_the_other_environment_are_rejected(): void
    {
        Http::fake(['*' => Http::response($this->artwork(['environment' => 'live']))]);

        $this->expectException(PrintletException::class);
        $this->expectExceptionMessage('different environment');

        $this->client()->getArtwork('art_1');
    }

    public function test_live_key_is_refused_unless_explicitly_allowed(): void
    {
        Http::fake(['*' => Http::response($this->artwork(['environment' => 'live']))]);

        try {
            $this->client('prnt_live_abc')->getArtwork('art_1');
            $this->fail('Expected exception');
        } catch (PrintletException $e) {
            $this->assertSame('config_live_not_allowed', $e->errorCode);
        }

        $this->assertSame('live', $this->client('prnt_live_abc', allowLive: true)->getArtwork('art_1')->environment);
    }

    public function test_missing_or_malformed_key_fails_fast_and_is_redacted_in_debug_output(): void
    {
        $this->assertFalse((new PrintletConfig(self::BASE, null))->isConfigured());
        $this->assertFalse((new PrintletConfig(self::BASE, 'sk_wrong'))->isConfigured());

        $debug = print_r((new PrintletConfig(self::BASE, 'prnt_test_secretkey', 'whsec_x')), true);
        $this->assertStringNotContainsString('prnt_test_secretkey', $debug);
        $this->assertStringNotContainsString('whsec_x', $debug);
    }

    public function test_a_retry_of_the_same_operation_reuses_the_idempotency_key_and_a_changed_payload_does_not(): void
    {
        $design = Design::factory()->create();
        $operations = app(PrintletOperations::class);
        $keys = [];

        $attempt = function (array $payload) use ($operations, $design, &$keys) {
            return $operations->run($design, 'createArtworkUploadIntent', $payload, function (string $key) use (&$keys) {
                $keys[] = $key;

                if (count($keys) === 1) {
                    throw new PrintletException('timeout', errorCode: 'connection_failed', retryable: true);
                }

                return 'ok';
            });
        };

        try {
            $attempt(['mime' => 'image/png']);
        } catch (PrintletException) {
        }
        $attempt(['mime' => 'image/png']);

        $this->assertSame($keys[0], $keys[1]);
        $this->assertSame(PrintletOperation::SUCCEEDED, PrintletOperation::firstOrFail()->status);
        $this->assertSame(2, PrintletOperation::firstOrFail()->attempts);

        $attempt(['mime' => 'image/jpeg']);
        $this->assertNotSame($keys[1], $keys[2]);
    }
}
