<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class PrintletWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'whsec_test_secret';

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.printlet.webhook_secret' => self::SECRET]);
        $this->order = Order::create([
            'customer_id' => Customer::factory()->create()->id,
            'status' => 'processing',
            'total_price' => 100,
            'printlet_order_id' => 'po_1',
        ]);
    }

    private function body(string $eventId = 'evt_1'): string
    {
        return json_encode(['id' => $eventId, 'type' => 'order.shipped', 'resource' => ['id' => 'po_1']]);
    }

    private function send(string $body, array $headers = [])
    {
        $server = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $name => $value) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
        }

        return $this->call('POST', '/webhooks/printlet', [], [], [], $server, $body);
    }

    private function sig(string $payload): string
    {
        return hash_hmac('sha256', $payload, self::SECRET);
    }

    public function test_valid_signature_is_processed(): void
    {
        $body = $this->body();
        $this->send($body, ['X-Printlet-Signature' => $this->sig($body)])->assertOk();

        $this->assertSame('shipped', $this->order->fresh()->status->value);
    }

    public function test_sha256_prefixed_signature_is_accepted(): void
    {
        $body = $this->body();
        $this->send($body, ['X-Printlet-Signature' => 'sha256='.$this->sig($body)])->assertOk();
    }

    public function test_missing_signature_is_rejected(): void
    {
        $this->send($this->body())->assertStatus(401);
        $this->assertSame('processing', $this->order->fresh()->status->value);
    }

    public function test_missing_signature_is_rejected_even_in_local_environment(): void
    {
        $this->app['env'] = 'local';

        $this->send($this->body())->assertStatus(401);
        $this->assertSame('processing', $this->order->fresh()->status->value);
    }

    public function test_unconfigured_secret_is_rejected_even_in_local_environment(): void
    {
        config(['services.printlet.webhook_secret' => '']);
        $this->app['env'] = 'local';

        $this->send($this->body())->assertStatus(503);
        $this->send($this->body(), ['X-Printlet-Signature' => hash_hmac('sha256', $this->body(), '')])->assertStatus(503);
        $this->assertSame('processing', $this->order->fresh()->status->value);
    }

    public function test_wrong_signature_is_rejected(): void
    {
        $body = $this->body();
        $this->send($body, ['X-Printlet-Signature' => hash_hmac('sha256', $body, 'other')])->assertStatus(401);
        $this->send($body, ['X-Printlet-Signature' => 'garbage'])->assertStatus(401);
    }

    public function test_tampered_body_is_rejected(): void
    {
        $sig = $this->sig($this->body());
        $this->send($this->body('evt_other'), ['X-Printlet-Signature' => $sig])->assertStatus(401);
    }

    public function test_timestamped_signature_must_cover_the_timestamp(): void
    {
        $body = $this->body();
        $ts = (string) time();

        $this->send($body, ['X-Printlet-Signature' => $this->sig($ts.'.'.$body), 'X-Printlet-Timestamp' => $ts])->assertOk();

        // A body-only signature must not be accepted when a (unsigned) timestamp header is attached.
        $this->send($this->body('evt_2'), ['X-Printlet-Signature' => $this->sig($this->body('evt_2')), 'X-Printlet-Timestamp' => $ts])->assertStatus(401);
    }

    public function test_stale_timestamp_is_rejected_even_with_valid_signature(): void
    {
        $body = $this->body();
        $ts = (string) (time() - 3600);

        $this->send($body, ['X-Printlet-Signature' => $this->sig($ts.'.'.$body), 'X-Printlet-Timestamp' => $ts])->assertStatus(401);
        $this->assertSame('processing', $this->order->fresh()->status->value);
    }

    public function test_rejections_do_not_log_request_headers(): void
    {
        Log::spy();

        $this->send($this->body(), ['X-Printlet-Signature' => 'garbage'])->assertStatus(401);

        Log::shouldHaveReceived('warning')
            ->withArgs(fn ($message, $context = []) => ! array_key_exists('headers', $context))
            ->once();
    }
}
