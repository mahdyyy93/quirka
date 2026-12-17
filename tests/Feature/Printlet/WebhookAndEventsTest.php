<?php

namespace Tests\Feature\Printlet;

use App\Contracts\PrintletClient;
use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Order;
use App\Models\PrintletEvent;
use App\Models\PrintletSyncCursor;
use App\Services\Printlet\Data\Artwork;
use App\Services\Printlet\Data\CursorPage;
use App\Services\Printlet\Data\PrintletOrder;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\PrintletConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\Support\RecordingPrintletClient;
use Tests\TestCase;

class WebhookAndEventsTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'whsec_test_secret';

    private RecordingPrintletClient $printlet;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.printlet.webhook_secret' => self::SECRET]);
        $this->printlet = new RecordingPrintletClient;
        $this->app->instance(PrintletClient::class, $this->printlet);
        $this->app->instance(PrintletConfig::class, new PrintletConfig('https://x.test', 'prnt_test_k'));

        $this->order = Order::create([
            'customer_id' => Customer::factory()->create()->id,
            'status' => 'processing',
            'payment_status' => 'unpaid',
            'payment_method' => 'cod',
            'total_price' => 100,
            'printlet_order_id' => 'po_1',
        ]);

        $this->printlet->on('getOrder', fn ($id) => new PrintletOrder($id, 'm', 'shipped', 'committed', 'test', 5));
    }

    private function event(string $id = 'evt_1', string $type = 'order.shipped', array $resource = ['id' => 'po_1'], string $environment = 'test'): array
    {
        return ['id' => $id, 'type' => $type, 'api_version' => 'v1', 'environment' => $environment, 'occurred_at' => '2026-12-13T10:00:00Z', 'installation_id' => 'inst_1', 'resource' => $resource];
    }

    private function send(string $body, ?string $signature = null, ?int $timestamp = null, bool $withTimestamp = true)
    {
        $timestamp ??= time();
        $server = ['CONTENT_TYPE' => 'application/json'];

        if ($withTimestamp) {
            $server['HTTP_PRINTLET_TIMESTAMP'] = (string) $timestamp;
        }

        $server['HTTP_PRINTLET_SIGNATURE'] = $signature ?? $this->sign($body, $timestamp);

        return $this->call('POST', '/webhooks/printlet', [], [], [], $server, $body);
    }

    private function sign(string $body, int $timestamp, string $secret = self::SECRET): string
    {
        return 'v1='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    public function test_valid_delivery_is_persisted_then_processed_by_refetching_the_order(): void
    {
        $this->send(json_encode($this->event()))->assertOk();

        $event = PrintletEvent::firstOrFail();
        $this->assertNotNull($event->processed_at);
        $this->assertSame('webhook', $event->source);
        $this->assertSame(OrderStatus::SHIPPED, $this->order->fresh()->status);
        $this->assertSame(5, $this->order->fresh()->printlet_resource_version);
        $this->assertSame('unpaid', $this->order->fresh()->payment_status);
        $this->assertSame(['getOrder'], array_column($this->printlet->calls, 0));
    }

    public function test_signature_is_computed_over_the_exact_raw_bytes(): void
    {
        $raw = "{\n  \"id\": \"evt_ws\", \"type\": \"order.shipped\",\n \"resource\": {\"id\": \"po_1\"} }";

        $this->send($raw)->assertOk();
        $this->assertDatabaseHas('printlet_events', ['event_id' => 'evt_ws']);

        $reformatted = json_encode(json_decode($raw));
        $this->send($reformatted, $this->sign($raw, time()))->assertUnauthorized();
    }

    public function test_any_matching_v1_entry_is_accepted_during_secret_rotation(): void
    {
        $now = time();
        $first = json_encode($this->event('evt_r1'));
        $second = json_encode($this->event('evt_r2'));

        $this->send($first, $this->sign($first, $now, 'whsec_new').','.$this->sign($first, $now), $now)->assertOk();
        $this->send($second, $this->sign($second, $now).','.$this->sign($second, $now, 'whsec_other'), $now)->assertOk();

        $this->assertSame(['evt_r1', 'evt_r2'], PrintletEvent::orderBy('id')->pluck('event_id')->all());
    }

    public function test_signatures_without_the_v1_prefix_or_signed_with_another_secret_are_rejected(): void
    {
        $now = time();
        $body = json_encode($this->event());

        $this->send($body, hash_hmac('sha256', $now.'.'.$body, self::SECRET), $now)->assertUnauthorized();
        $this->send($body, $this->sign($body, $now, 'whsec_other').','.$this->sign($body, $now, 'whsec_older'), $now)->assertUnauthorized();

        $this->assertSame(0, PrintletEvent::count());
    }

    public function test_unsigned_badly_signed_untimestamped_and_stale_deliveries_are_rejected_and_not_stored(): void
    {
        $body = json_encode($this->event());

        $this->send($body, signature: 'deadbeef')->assertUnauthorized();
        $this->send($body, withTimestamp: false)->assertUnauthorized();
        $this->send($body, timestamp: time() - 301)->assertUnauthorized();
        $this->send($body.' ')->assertOk();

        $stale = time() - 400;
        $this->send($body, $this->sign($body, $stale), $stale)->assertUnauthorized();

        $this->assertSame(1, PrintletEvent::count());
        $this->assertSame(OrderStatus::SHIPPED, $this->order->fresh()->status);
    }

    public function test_receiver_fails_closed_without_a_secret(): void
    {
        config(['services.printlet.webhook_secret' => '']);

        $this->send(json_encode($this->event()))->assertStatus(503);
        $this->assertSame(0, PrintletEvent::count());
    }

    public function test_replayed_event_ids_are_acknowledged_but_processed_once(): void
    {
        $body = json_encode($this->event());

        $this->send($body)->assertOk();
        $this->send($body)->assertOk()->assertJson(['message' => 'Event already received']);

        $this->assertSame(1, PrintletEvent::count());
        $this->assertCount(1, $this->printlet->callsTo('getOrder'));
    }

    public function test_event_is_kept_when_processing_fails_permanently(): void
    {
        $this->printlet->on('getOrder', fn () => throw new PrintletException('gone', 404, 'not_found'));

        $this->send(json_encode($this->event()))->assertOk();

        $event = PrintletEvent::firstOrFail();
        $this->assertNull($event->processed_at);
        $this->assertStringContainsString('not_found', $event->error);
    }

    public function test_events_from_another_environment_are_recorded_but_ignored(): void
    {
        $this->send(json_encode($this->event(environment: 'live')))->assertOk();

        $this->assertSame([], $this->printlet->calls);
        $this->assertStringContainsString('different environment', PrintletEvent::firstOrFail()->error);
        $this->assertSame(OrderStatus::PROCESSING, $this->order->fresh()->status);
    }

    public function test_out_of_order_events_never_move_an_order_backwards(): void
    {
        $this->order->update(['status' => 'delivered']);
        $this->printlet->on('getOrder', fn ($id) => new PrintletOrder($id, 'm', 'in_production', 'committed', 'test', 6));

        $this->send(json_encode($this->event('evt_old', 'order.in_production')))->assertOk();

        $this->assertSame(OrderStatus::DELIVERED, $this->order->fresh()->status);
    }

    public function test_cancelled_orders_stay_cancelled_and_failed_orders_go_on_hold(): void
    {
        $this->printlet->on('getOrder', fn ($id) => new PrintletOrder($id, 'm', 'failed', 'failed', 'test', 7));
        $this->send(json_encode($this->event('evt_f', 'order.failed')))->assertOk();
        $this->assertSame(OrderStatus::ON_HOLD, $this->order->fresh()->status);

        $this->order->update(['status' => 'cancelled']);
        $this->printlet->on('getOrder', fn ($id) => new PrintletOrder($id, 'm', 'shipped', 'committed', 'test', 8));
        $this->send(json_encode($this->event('evt_s', 'order.shipped')))->assertOk();
        $this->assertSame(OrderStatus::CANCELLED, $this->order->fresh()->status);
    }

    public function test_artwork_events_refresh_the_design(): void
    {
        $design = Design::factory()->create(['printlet_artwork_id' => 'art_1', 'artwork_status' => 'processing']);
        $this->printlet->on('getArtwork', fn ($id) => new Artwork($id, 4, 'failed', 'test', null, null, ['Too small']));

        $this->send(json_encode($this->event('evt_a', 'artwork.failed', ['id' => 'art_1'])))->assertOk();

        $design->refresh();
        $this->assertSame('failed', $design->artwork_status);
        $this->assertSame(['Too small'], $design->artwork_warnings);
    }

    public function test_events_are_routed_by_the_documented_resource_type(): void
    {
        $this->send(json_encode($this->event('evt_t', 'order.updated', ['type' => 'order', 'id' => 'po_1', 'version' => 5, 'data' => ['status' => 'shipped']])))->assertOk();
        $this->send(json_encode($this->event('evt_p', 'test.ping', ['type' => 'installation', 'id' => 'inst_1', 'version' => 1, 'data' => ['message' => 'hi']])))->assertOk();

        $this->assertSame(OrderStatus::SHIPPED, $this->order->fresh()->status);
        $this->assertStringContainsString('installation event', PrintletEvent::where('event_id', 'evt_p')->value('error'));
        $this->assertSame(['getOrder'], array_column($this->printlet->calls, 0));
    }

    public function test_unknown_event_types_and_unknown_orders_are_acknowledged_and_ignored(): void
    {
        $this->send(json_encode($this->event('evt_x', 'wallet.funded', ['id' => 'w1'])))->assertOk();
        $this->send(json_encode($this->event('evt_y', 'order.shipped', ['id' => 'someone-elses-order'])))->assertOk();

        $this->assertSame(2, PrintletEvent::whereNotNull('processed_at')->count());
        $this->assertSame([], $this->printlet->calls);
    }

    public function test_poller_records_pages_dedupes_against_webhooks_and_keeps_the_cursor_in_the_database(): void
    {
        $this->send(json_encode($this->event('evt_1')))->assertOk();

        $this->printlet->on('listEvents', function (?string $after) {
            return $after === null
                ? new CursorPage([$this->event('evt_1'), $this->event('evt_2', 'order.shipped')], 'cursor-1', true)
                : new CursorPage([$this->event('evt_3', 'catalog.product.updated', ['id' => 'p1'])], 'cursor-2', false);
        });
        Bus::fake();

        $this->artisan('printlet:sync-events')->assertSuccessful();

        $this->assertSame(['evt_1', 'evt_2', 'evt_3'], PrintletEvent::orderBy('id')->pluck('event_id')->all());
        $this->assertSame('cursor-2', PrintletSyncCursor::get('events'));
        $this->assertSame(['poll', 'poll'], PrintletEvent::whereIn('event_id', ['evt_2', 'evt_3'])->orderBy('id')->pluck('source')->all());

        $this->artisan('printlet:sync-events --reset-cursor')->assertSuccessful();
        $this->assertSame(3, PrintletEvent::count());
    }

    public function test_catalog_events_are_queued_before_the_events_that_depend_on_them(): void
    {
        $this->printlet->on('listEvents', fn () => new CursorPage([
            $this->event('evt_o', 'order.shipped'),
            $this->event('evt_c', 'catalog.changed', ['id' => 'p1']),
        ], 'c', false));
        Bus::fake();

        $this->artisan('printlet:sync-events')->assertSuccessful();

        $this->assertSame(['evt_c', 'evt_o'], PrintletEvent::orderBy('id')->pluck('event_id')->all());
    }
}
