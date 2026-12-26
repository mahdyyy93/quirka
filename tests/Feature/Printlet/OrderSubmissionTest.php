<?php

namespace Tests\Feature\Printlet;

use App\Contracts\PrintletClient;
use App\Enums\OrderStatus;
use App\Jobs\Printlet\CommitFulfillmentPaymentJob;
use App\Jobs\Printlet\SubmitOrderToPrintletJob;
use App\Jobs\Printlet\VerifyCodOrderJob;
use App\Models\CatalogCountry;
use App\Models\CatalogShippingMethod;
use App\Models\Customer;
use App\Models\DiscountCode;
use App\Models\FulfillmentSetting;
use App\Models\Order;
use App\Models\PricingSetting;
use App\Models\User;
use App\Services\Printlet\Catalog\CatalogCityResolver;
use App\Services\Printlet\Data\Money;
use App\Services\Printlet\Data\PrintletOrder;
use App\Services\Printlet\Data\Quote;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\Orders\PrintletOrderStatusMapper;
use App\Services\Printlet\PrintletConfig;
use App\Services\Printlet\PrintletOperations;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\CreatesListings;
use Tests\Support\RecordingPrintletClient;
use Tests\TestCase;

class OrderSubmissionTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    private RecordingPrintletClient $printlet;

    protected function setUp(): void
    {
        parent::setUp();

        PricingSetting::current();
        $this->printlet = new RecordingPrintletClient;
        $this->app->instance(PrintletClient::class, $this->printlet);
        $this->app->instance(PrintletConfig::class, new PrintletConfig('https://x.test', 'prnt_test_k'));

        $country = CatalogCountry::create(['printlet_id' => 'country-eg', 'revision' => 1, 'code' => 'EG', 'name' => 'Egypt', 'currency' => 'EGP']);
        CatalogShippingMethod::create([
            'catalog_country_id' => $country->id,
            'printlet_id' => 'sm-1',
            'revision' => 1,
            'name' => 'Standard',
            'rates' => [['id' => 'r1', 'name' => 'Cairo', 'cities' => [['id' => 'city-cairo', 'name' => 'Cairo']], 'price_type' => 'flat', 'price' => []]],
        ]);

        $this->printlet
            ->on('createQuote', fn ($key, $payload) => new Quote('quote-1', 'valid', Money::fromArray(['amount' => '245.00', 'currency' => 'EGP']), Money::fromArray(['amount' => '45.00', 'currency' => 'EGP']), '2026-12-13T12:00:00Z'))
            ->on('createOrder', fn ($key, $payload) => new PrintletOrder('po_1', $payload['merchant_order_id'], $payload['end_customer_payment']['method'] === 'cod' ? 'pending_verification' : 'payment_required', 'not_committed', 'test', 1));
    }

    /**
     * Place a real checkout (cost 100 × 2 = 200 items) and return the order. Unless $phoneVerified, the order
     * looks like one placed before WhatsApp verification existed, so COD still needs an admin.
     */
    private function placeOrder(string $method = 'cod', bool $phoneVerified = false, ?string $discountCode = null): Order
    {
        // Checkout must not auto-submit here: each test runs the job itself.
        $configured = app(PrintletConfig::class);
        $this->app->instance(PrintletConfig::class, new PrintletConfig('https://x.test', null));

        [$listing, [$variant]] = $this->makeLiveListing([['A4', 100.0, 155.0]]);
        $listing->design->update(['printlet_artwork_id' => 'art_9', 'artwork_revision' => 3, 'artwork_status' => 'ready']);

        $user = User::factory()->create(['role' => 'customer']);
        Customer::create(['user_id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'phone' => '+201012345678', 'phone_verified_at' => now()]);

        $this->actingAs($user)->postJson(route('cart.add'), ['quantity' => 2, 'listing_variant_id' => $variant->id])->assertOk();
        $this->post(route('checkout.store'), [
            'payment_method' => $method,
            'submit_token' => (string) Str::uuid(),
            'phone' => '01012345678',
            'address_line_1' => 'Zamalek',
            'city_id' => 'city_cairo',
            'discount_code' => $discountCode,
        ])->assertRedirect();

        $this->app->instance(PrintletConfig::class, $configured);

        $order = Order::firstOrFail();

        if (! $phoneVerified) {
            $order->update(['phone_verified_at' => null]);
        }

        return $order;
    }

    public function test_a_discounted_cod_order_asks_printlet_to_collect_the_discounted_total(): void
    {
        DiscountCode::factory()->fixed(20)->create(['code' => 'LAUNCH']);
        $order = $this->placeOrder('cod', discountCode: 'launch');

        $this->assertEquals(20.00, (float) $order->discount_amount);
        $this->assertEquals(290.00, (float) $order->total_price);

        SubmitOrderToPrintletJob::dispatchSync($order->id);

        [, $payload] = $this->printlet->callsTo('createOrder')[0];
        $this->assertSame('290.00', $payload['end_customer_payment']['collection_amount']);
    }

    public function test_cod_order_is_quoted_then_ordered_with_the_configured_items_and_artwork(): void
    {
        $order = $this->placeOrder('cod');

        SubmitOrderToPrintletJob::dispatchSync($order->id);

        [$key, $quote] = $this->printlet->callsTo('createQuote')[0];
        $this->assertSame('quote-'.$order->merchant_order_id, $quote['merchant_quote_id']);
        $this->assertSame(['country_id' => 'country-eg', 'currency' => 'EGP'], $quote['market']);
        $this->assertSame('sm-1', $quote['shipping']['method_id']);
        $this->assertSame('city-cairo', $quote['shipping']['recipient']['city_id']);
        $line = $quote['items'][0];
        $this->assertSame(2, $line['configuration']['quantity']);
        $this->assertSame(['id' => 'art_9', 'revision' => 3], $line['configuration']['print_areas'][0]['artwork']);
        $this->assertSame('center', $line['configuration']['print_areas'][0]['placement_preset']);

        [, $payload] = $this->printlet->callsTo('createOrder')[0];
        $this->assertSame('quote-1', $payload['quote_id']);
        $this->assertSame('cod', $payload['end_customer_payment']['method']);
        $this->assertSame(number_format((float) $order->total_price, 2, '.', ''), $payload['end_customer_payment']['collection_amount']);

        $order->refresh();
        $this->assertSame('po_1', $order->printlet_order_id);
        $this->assertSame('quote-1', $order->printlet_quote_id);
        $this->assertSame(1, $order->printlet_resource_version);
        $this->assertSame('pending_verification', $order->printlet_status->value);
        $this->assertFalse($order->isPendingSubmission());
        $this->assertSame('unpaid', $order->payment_status);
    }

    public function test_instapay_order_waits_for_payment_verification_and_is_sent_prepaid(): void
    {
        $order = $this->placeOrder('instapay');

        SubmitOrderToPrintletJob::dispatchSync($order->id);
        $this->assertSame([], $this->printlet->calls);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->postJson(route('orders.verify-instapay', $order))->assertOk();

        [, $payload] = $this->printlet->callsTo('createOrder')[0];
        $this->assertSame(['method' => 'prepaid', 'currency' => 'EGP'], $payload['end_customer_payment']);
        $this->assertSame('po_1', $order->fresh()->printlet_order_id);
    }

    public function test_submit_is_idempotent_once_the_order_has_been_sent(): void
    {
        $order = $this->placeOrder('cod');

        SubmitOrderToPrintletJob::dispatchSync($order->id);
        SubmitOrderToPrintletJob::dispatchSync($order->id);

        $this->assertCount(1, $this->printlet->callsTo('createOrder'));
        $this->assertCount(1, $this->printlet->callsTo('createQuote'));
    }

    public function test_quote_above_the_price_snapshot_holds_the_order_for_review(): void
    {
        $order = $this->placeOrder('cod');
        $this->printlet->on('createQuote', fn () => new Quote('quote-2', 'valid', Money::fromArray(['amount' => '260.00', 'currency' => 'EGP']), Money::fromArray(['amount' => '45.00', 'currency' => 'EGP']), 'later'));

        SubmitOrderToPrintletJob::dispatchSync($order->id);

        $order->refresh();
        $this->assertSame(OrderStatus::ON_HOLD, $order->status);
        $this->assertStringContainsString('above', $order->submission_error);
        $this->assertSame([], $this->printlet->callsTo('createOrder'));
    }

    public function test_artwork_that_is_not_ready_holds_the_order_without_calling_printlet(): void
    {
        $order = $this->placeOrder('cod');
        $order->items->first()->design->update(['artwork_status' => 'processing']);

        SubmitOrderToPrintletJob::dispatchSync($order->id);

        $order->refresh();
        $this->assertSame(OrderStatus::ON_HOLD, $order->status);
        $this->assertStringContainsString('artwork_not_ready', $order->submission_error);
        $this->assertSame([], $this->printlet->calls);
    }

    public function test_a_timeout_retry_reuses_the_idempotency_key_for_the_quote_and_the_order(): void
    {
        $order = $this->placeOrder('cod');
        $attempts = 0;
        $quote = $this->printlet->handlers['createQuote'];
        $this->printlet->on('createQuote', function ($key, $payload) use (&$attempts, $quote) {
            if (++$attempts === 1) {
                throw new PrintletException('timeout', errorCode: 'connection_failed', retryable: true);
            }

            return $quote($key, $payload);
        });

        (new SubmitOrderToPrintletJob($order->id))->handle(...$this->handleArguments());
        $this->assertTrue($order->fresh()->isPendingSubmission());

        (new SubmitOrderToPrintletJob($order->id))->handle(...$this->handleArguments());

        $keys = array_column($this->printlet->callsTo('createQuote'), 0);
        $this->assertCount(2, $keys);
        $this->assertSame($keys[0], $keys[1]);
        $this->assertFalse($order->fresh()->isPendingSubmission());
    }

    public function test_unverified_cod_orders_are_never_committed_and_verification_commits_only_when_enabled(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        Queue::fake([CommitFulfillmentPaymentJob::class]);
        FulfillmentSetting::current()->update(['auto_commit_cod' => true]);
        $order = $this->placeOrder('cod');
        $admin = User::factory()->create(['role' => 'admin']);

        SubmitOrderToPrintletJob::dispatchSync($order->id);
        Queue::assertNothingPushed();

        $this->printlet->on('setCodVerification', fn ($key, $id, $status, $reference) => new PrintletOrder($id, $order->merchant_order_id, 'accepted', 'not_committed', 'test', 2));

        $this->actingAs($admin)->postJson(route('orders.verify-cod', $order))->assertOk();

        $order->refresh();
        $this->assertSame('verified', $order->payment_status);
        $this->assertSame(OrderStatus::PROCESSING, $order->status);
        $this->assertSame(2, $order->printlet_resource_version);
        Queue::assertPushed(CommitFulfillmentPaymentJob::class);
    }

    public function test_cod_orders_from_a_whatsapp_verified_phone_are_verified_with_printlet_after_submission(): void
    {
        Queue::fake([CommitFulfillmentPaymentJob::class]);
        FulfillmentSetting::current()->update(['auto_commit_cod' => true]);
        $order = $this->placeOrder('cod', phoneVerified: true);
        $this->printlet->on('setCodVerification', fn ($key, $id, $status, $reference) => new PrintletOrder($id, $order->merchant_order_id, 'accepted', 'not_committed', 'test', 2));

        SubmitOrderToPrintletJob::dispatchSync($order->id);
        VerifyCodOrderJob::dispatchSync($order->id);

        $calls = $this->printlet->callsTo('setCodVerification');
        $this->assertCount(1, $calls);
        [, $id, $status, $reference] = $calls[0];
        $this->assertSame(['po_1', 'verified', 'whatsapp-'.$order->merchant_order_id], [$id, $status, $reference]);

        $order->refresh();
        $this->assertSame('verified', $order->payment_status);
        $this->assertSame(OrderStatus::PROCESSING, $order->status);
        Queue::assertPushed(CommitFulfillmentPaymentJob::class);
    }

    public function test_a_failed_automatic_cod_verification_is_left_for_an_admin(): void
    {
        $order = $this->placeOrder('cod', phoneVerified: true);
        $this->printlet->on('setCodVerification', fn () => throw new PrintletException('Order not verifiable.', 422, 'invalid_state'));

        SubmitOrderToPrintletJob::dispatchSync($order->id);

        $order->refresh();
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame(OrderStatus::PENDING_VERIFICATION, $order->status);
        $this->assertStringContainsString('Automatic COD verification failed', (string) $order->submission_error);
    }

    public function test_prepaid_order_is_committed_from_the_wallet_with_the_current_resource_version_when_enabled(): void
    {
        FulfillmentSetting::current()->update(['auto_commit_prepaid' => true]);
        $this->printlet->on('createOrderPaymentSession', fn ($key, $id, $version, $method) => ['payment_method' => 'wallet', 'order' => ['id' => $id, 'merchant_order_id' => 'm', 'status' => 'accepted', 'payment_status' => 'committed', 'environment' => 'test', 'resource_version' => $version + 1]]);
        $order = $this->placeOrder('instapay');
        $order->update(['payment_status' => 'paid']);

        SubmitOrderToPrintletJob::dispatchSync($order->id);

        [, $id, $version, $method] = $this->printlet->callsTo('createOrderPaymentSession')[0];
        $this->assertSame(['po_1', 1, 'wallet'], [$id, $version, $method]);

        $order->refresh();
        $this->assertSame('committed', $order->printlet_payment_status);
        $this->assertSame(OrderStatus::PROCESSING, $order->status);
    }

    public function test_manual_commit_and_cancel_endpoints_are_permission_gated(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $order = $this->placeOrder('cod');
        SubmitOrderToPrintletJob::dispatchSync($order->id);
        $this->printlet->on('cancelOrder', fn ($key, $id) => new PrintletOrder($id, 'm', 'cancelled', 'not_committed', 'test', 3));

        $manager = User::factory()->create(['role' => 'manager']);
        $this->actingAs($manager)->postJson(route('orders.cancel', $order))->assertForbidden();
        $this->actingAs($manager)->postJson(route('orders.pay-fulfillment', $order))->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->postJson(route('orders.cancel', $order))->assertOk();

        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
    }

    /**
     * @return array<int, mixed>
     */
    private function handleArguments(): array
    {
        return [
            app(PrintletClient::class),
            app(PrintletOperations::class),
            app(CatalogCityResolver::class),
            app(PrintletOrderStatusMapper::class),
            app(PrintletConfig::class),
        ];
    }
}
