<?php

namespace Tests\Feature\Wallet;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PricingSetting;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class WalletMicroLedgerTest extends TestCase
{
    use RefreshDatabase;

    protected WalletService $walletService;

    protected function setUp(): void
    {
        parent::setUp();
        PricingSetting::current(); // Ensure settings with payout_holding_days = 14
        $this->walletService = app(WalletService::class);
    }

    public function test_delivered_order_triggers_escrow_hold_for_artist_and_platform_cut(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);
        $customerUser = User::factory()->create(['role' => 'customer']);
        $customer = Customer::factory()->create(['user_id' => $customerUser->id]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'processing',
            'total_price' => 300.00,
            'shipping_amount' => 40.00,
            'payment_method' => 'instapay',
            'payment_status' => 'paid',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'artist_id' => $artist->id,
            'quantity' => 2,
            'unit_price' => 130.00,
            'print_cost' => 60.00,
            'artist_profit' => 45.00, // Total cut = 45 * 2 = 90.00
            'platform_cut' => 15.00,
            'platform_fixed_fee' => 10.00, // Total platform = (15 + 10) * 2 = 50.00
        ]);

        // Trigger delivery
        $order->update(['status' => 'delivered']);

        $artistWallet = Wallet::forUser($artist);
        $this->assertEquals(90.00, (float) $artistWallet->pending_balance);
        $this->assertEquals(0.00, (float) $artistWallet->balance);
        $this->assertEquals(0.00, (float) $artistWallet->total_paid_out);

        // Verify transaction micro-ledger
        $tx = WalletTransaction::where('wallet_id', $artistWallet->id)->first();
        $this->assertNotNull($tx);
        $this->assertEquals('credit', $tx->type);
        $this->assertEquals('order_escrow_hold', $tx->category);
        $this->assertEquals(90.00, (float) $tx->amount);
        $this->assertEquals('pending', $tx->status);
        $this->assertEquals(Order::class, $tx->reference_type);
        $this->assertEquals($order->id, $tx->reference_id);
        $this->assertNotNull($tx->hold_until);
        $this->assertTrue($tx->hold_until->isFuture());

        // Platform wallet check
        $platformWallet = Wallet::platform();
        $this->assertEquals(50.00, (float) $platformWallet->balance);
    }

    public function test_an_artist_code_discount_is_taken_from_the_artists_escrow_and_not_from_quirka(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);
        $order = $this->discountedOrder($artist, artistDiscount: 30.00, platformDiscount: 0.00);

        $order->update(['status' => 'delivered']);

        // Artist: 45 × 2 − 30 = 60; Quirka: (15 + 10) × 2 = 50.
        $this->assertEquals(60.00, (float) Wallet::forUser($artist->id)->fresh()->pending_balance);
        $this->assertEquals(60.00, (float) WalletTransaction::where('category', 'order_escrow_hold')->value('amount'));
        $this->assertEquals(50.00, (float) Wallet::platform()->fresh()->balance);
    }

    public function test_a_platform_code_discount_is_taken_from_quirkas_revenue_and_not_from_the_artist(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);
        $order = $this->discountedOrder($artist, artistDiscount: 0.00, platformDiscount: 20.00);

        $order->update(['status' => 'delivered']);

        // Artist: 45 × 2 = 90; Quirka: (15 + 10) × 2 − 20 = 30.
        $this->assertEquals(90.00, (float) Wallet::forUser($artist->id)->fresh()->pending_balance);
        $this->assertEquals(30.00, (float) Wallet::platform()->fresh()->balance);
        $this->assertEquals(30.00, (float) WalletTransaction::where('category', 'platform_fee_collected')->value('amount'));
    }

    public function test_cancelling_a_discounted_order_after_delivery_reverses_only_what_was_booked(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);
        $order = $this->discountedOrder($artist, artistDiscount: 30.00, platformDiscount: 20.00);
        $order->update(['status' => 'delivered']);

        $this->walletService->cancelOrderEscrow($order->fresh());

        $this->assertEquals(0.00, (float) Wallet::forUser($artist->id)->fresh()->pending_balance);
        $this->assertEquals(0.00, (float) Wallet::platform()->fresh()->balance);
    }

    /**
     * A paid order of 2 × 130 (artist profit 45, platform cut 15 + fee 10 per unit) with a discount split.
     */
    private function discountedOrder(User $artist, float $artistDiscount, float $platformDiscount): Order
    {
        $order = Order::create([
            'customer_id' => Customer::factory()->create()->id,
            'status' => 'processing',
            'total_price' => 260.00 - $artistDiscount - $platformDiscount,
            'discount_amount' => $artistDiscount + $platformDiscount,
            'payment_method' => 'instapay',
            'payment_status' => 'paid',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'artist_id' => $artist->id,
            'quantity' => 2,
            'unit_price' => 130.00,
            'print_cost' => 60.00,
            'artist_profit' => 45.00,
            'platform_cut' => 15.00,
            'platform_fixed_fee' => 10.00,
            'artist_discount' => $artistDiscount,
            'platform_discount' => $platformDiscount,
        ]);

        return $order;
    }

    public function test_escrow_hold_is_idempotent(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);
        $customerUser = User::factory()->create(['role' => 'customer']);
        $customer = Customer::factory()->create(['user_id' => $customerUser->id]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'delivered',
            'delivered_at' => now(),
            'total_price' => 200.00,
            'payment_status' => 'paid',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'artist_id' => $artist->id,
            'quantity' => 1,
            'unit_price' => 200.00,
            'print_cost' => 80.00,
            'artist_profit' => 60.00,
            'platform_cut' => 30.00,
            'platform_fixed_fee' => 10.00,
        ]);

        // Explicitly call twice
        $this->walletService->holdOrderEarnings($order);
        $this->walletService->holdOrderEarnings($order);

        $artistWallet = Wallet::forUser($artist);
        $this->assertEquals(60.00, (float) $artistWallet->pending_balance);

        $txCount = WalletTransaction::where('wallet_id', $artistWallet->id)->count();
        $this->assertEquals(1, $txCount);
    }

    /**
     * A paid, delivered order whose artist earns `$artistProfit`; its escrow hold is created by the delivery observer.
     */
    private function deliveredOrder(User $artist, float $artistProfit, float $platformCut = 0.00, string $paymentStatus = 'paid'): Order
    {
        $order = Order::create([
            'customer_id' => Customer::factory()->create()->id,
            'status' => 'processing',
            'total_price' => 300.00,
            'payment_method' => 'instapay',
            'payment_status' => $paymentStatus,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'artist_id' => $artist->id,
            'quantity' => 1,
            'unit_price' => 200.00,
            'print_cost' => 100.00,
            'artist_profit' => $artistProfit,
            'platform_cut' => $platformCut,
            'platform_fixed_fee' => 0.00,
        ]);

        $order->update(['status' => 'delivered']);

        return $order;
    }

    public function test_payout_settles_matured_holds_deducts_pending_balance_and_records_transfer_reference(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $artist = User::factory()->create(['role' => 'artist']);
        $order = $this->deliveredOrder($artist, 250.00);
        $wallet = Wallet::forUser($artist);
        $wallet->update(['payout_method' => 'instapay', 'payout_details' => ['instapay_handle' => 'artist@instapay']]);

        $this->travel(15)->days();

        $payoutTx = $this->walletService->recordManualArtistPayout(
            wallet: $wallet,
            amount: 250.00,
            transferReference: 'IPA-REF-998811',
            admin: $admin,
            notes: 'October settlement'
        );

        $wallet->refresh();
        $this->assertEquals(0.00, (float) $wallet->pending_balance);
        $this->assertEquals(250.00, (float) $wallet->total_paid_out);

        $this->assertEquals('manual_artist_payout', $payoutTx->category);
        $this->assertEquals('debit', $payoutTx->type);
        $this->assertEquals(250.00, (float) $payoutTx->amount);
        $this->assertEquals('IPA-REF-998811', $payoutTx->transfer_reference);
        $this->assertEquals($admin->id, $payoutTx->transferred_by);
        $this->assertEquals('completed', $payoutTx->status);

        $hold = WalletTransaction::where('category', 'order_escrow_hold')->where('reference_id', $order->id)->firstOrFail();
        $this->assertEquals('cleared', $hold->status);
        $this->assertEquals('IPA-REF-998811', $hold->transfer_reference);
    }

    public function test_earnings_still_in_the_holding_period_cannot_be_paid_out(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $artist = User::factory()->create(['role' => 'artist']);
        $this->deliveredOrder($artist, 250.00);
        $wallet = Wallet::forUser($artist);

        $this->travel(5)->days();

        try {
            $this->walletService->recordManualArtistPayout($wallet, 250.00, 'IPA-TOO-EARLY', $admin);
            $this->fail('Expected the payout to be refused.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('no matured earnings', $e->getMessage());
        }

        $wallet->refresh();
        $this->assertEquals(250.00, (float) $wallet->pending_balance);
        $this->assertEquals(0.00, (float) $wallet->total_paid_out);
        $this->assertSame(0, WalletTransaction::where('category', 'manual_artist_payout')->count());
    }

    public function test_a_payout_must_equal_whole_matured_holds_and_can_be_limited_to_chosen_orders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $artist = User::factory()->create(['role' => 'artist']);
        $first = $this->deliveredOrder($artist, 100.00);
        $second = $this->deliveredOrder($artist, 60.00);
        $wallet = Wallet::forUser($artist);

        $this->travel(15)->days();

        foreach ([200.00, 100.00, 159.99] as $wrongAmount) {
            try {
                $this->walletService->recordManualArtistPayout($wallet, $wrongAmount, 'IPA-WRONG', $admin);
                $this->fail("Expected {$wrongAmount} to be refused.");
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('whole matured holds', $e->getMessage());
            }
        }

        $this->walletService->recordManualArtistPayout($wallet, 100.00, 'IPA-FIRST', $admin, [$first->id]);

        $wallet->refresh();
        $this->assertEquals(60.00, (float) $wallet->pending_balance);
        $this->assertEquals('pending', WalletTransaction::where('category', 'order_escrow_hold')->where('reference_id', $second->id)->value('status'));
    }

    public function test_cannot_payout_more_than_pending_balance(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $artist = User::factory()->create(['role' => 'artist']);
        $wallet = Wallet::forUser($artist);
        $wallet->update(['pending_balance' => 100.00]);

        $this->expectException(InvalidArgumentException::class);

        $this->walletService->recordManualArtistPayout(
            wallet: $wallet,
            amount: 200.00,
            transferReference: 'IPA-OVERDRAFT',
            admin: $admin
        );
    }

    public function test_earnings_of_an_unpaid_order_are_not_booked_when_it_is_marked_delivered(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);

        $this->deliveredOrder($artist, 75.00, 25.00, paymentStatus: 'unpaid');

        $this->assertEquals(0.00, (float) Wallet::forUser($artist)->pending_balance);
        $this->assertEquals(0.00, (float) Wallet::platform()->balance);
        $this->assertSame(0, WalletTransaction::count());
    }

    public function test_cancelling_after_payout_claws_the_artist_back_and_reverses_the_platform_fee_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $artist = User::factory()->create(['role' => 'artist']);
        $order = $this->deliveredOrder($artist, 75.00, 30.00);
        $wallet = Wallet::forUser($artist);

        $this->travel(15)->days();
        $this->walletService->recordManualArtistPayout($wallet, 75.00, 'IPA-PAID', $admin);

        $order->update(['status' => 'cancelled']);
        $this->walletService->cancelOrderEscrow($order); // replay: must not double-reverse

        $wallet->refresh();
        $this->assertEquals(-75.00, (float) $wallet->pending_balance);
        $this->assertEquals(75.00, (float) $wallet->total_paid_out);
        $this->assertSame(1, WalletTransaction::where('category', 'order_clawback')->count());
        $this->assertEquals(0.00, (float) Wallet::platform()->balance);
        $this->assertSame(1, WalletTransaction::where('category', 'platform_fee_reversed')->count());
    }

    public function test_a_clawback_debt_is_netted_against_later_earnings_before_payout(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $artist = User::factory()->create(['role' => 'artist']);
        $wallet = Wallet::forUser($artist);
        $cancelled = $this->deliveredOrder($artist, 75.00);

        $this->travel(15)->days();
        $this->walletService->recordManualArtistPayout($wallet, 75.00, 'IPA-PAID', $admin);
        $cancelled->update(['status' => 'cancelled']);

        $this->deliveredOrder($artist, 60.00); // pending: -75 + 60
        $this->travel(15)->days();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('clawback');

        $this->walletService->recordManualArtistPayout($wallet->refresh(), 60.00, 'IPA-NET', $admin);
    }

    public function test_the_ledger_and_wallet_tables_enforce_their_uniqueness_rules(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);
        $order = $this->deliveredOrder($artist, 40.00);
        $wallet = Wallet::forUser($artist);

        $duplicate = fn () => WalletTransaction::create([
            'wallet_id' => $wallet->id,
            'type' => 'credit',
            'category' => 'order_escrow_hold',
            'amount' => 40.00,
            'status' => 'pending',
            'reference_type' => Order::class,
            'reference_id' => $order->id,
            'description' => 'duplicate',
        ]);
        $this->assertThrows($duplicate, UniqueConstraintViolationException::class);

        $this->assertSame(Wallet::platform()->id, Wallet::platform()->id);
        $this->assertThrows(
            fn () => Wallet::create(['type' => 'platform', 'platform_key' => 'platform']),
            UniqueConstraintViolationException::class
        );
    }

    public function test_order_cancellation_voids_pending_escrow(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);
        $customerUser = User::factory()->create(['role' => 'customer']);
        $customer = Customer::factory()->create(['user_id' => $customerUser->id]);

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'delivered',
            'delivered_at' => now(),
            'total_price' => 200.00,
            'payment_status' => 'paid',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'artist_id' => $artist->id,
            'quantity' => 1,
            'unit_price' => 200.00,
            'artist_profit' => 75.00,
        ]);

        $this->walletService->holdOrderEarnings($order);

        $wallet = Wallet::forUser($artist);
        $this->assertEquals(75.00, (float) $wallet->pending_balance);

        // Customer returns / cancels order
        $order->update(['status' => 'cancelled']);

        $wallet->refresh();
        $this->assertEquals(0.00, (float) $wallet->pending_balance);

        $holdTx = WalletTransaction::where('wallet_id', $wallet->id)
            ->where('category', 'order_escrow_hold')
            ->first();

        $this->assertEquals('cancelled', $holdTx->status);
    }

    public function test_record_printlet_remittance(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $remittance = $this->walletService->recordPrintletRemittance(
            amount: 4500.00,
            remittanceDate: '2026-10-31',
            referenceNumber: 'PRNT-DEPOSIT-8831',
            admin: $admin,
            notes: 'Weekly Cairo COD courier settlement'
        );

        $this->assertDatabaseHas('printlet_remittances', [
            'amount' => 4500.00,
            'reference_number' => 'PRNT-DEPOSIT-8831',
            'status' => 'received',
            'recorded_by' => $admin->id,
        ]);
    }

    public function test_delivery_credits_artist_and_platform_even_when_items_relation_was_cached_empty(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);
        $customer = Customer::factory()->create();

        // The "created" observer caches an empty items relation on this instance.
        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => 'processing',
            'total_price' => 300.00,
            'payment_method' => 'instapay',
            'payment_status' => 'paid',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'artist_id' => $artist->id,
            'quantity' => 1,
            'unit_price' => 200.00,
            'print_cost' => 100.00,
            'artist_profit' => 60.00,
            'platform_cut' => 30.00,
            'platform_fixed_fee' => 10.00,
        ]);

        $order->update(['status' => 'completed']);

        $this->assertEquals(60.00, (float) Wallet::forUser($artist)->pending_balance);
        $this->assertEquals(40.00, (float) Wallet::platform()->balance);
        $this->assertSame(2, WalletTransaction::count());
    }

    public function test_hold_failure_is_reported_not_silently_swallowed(): void
    {
        $artist = User::factory()->create(['role' => 'artist']);
        $customer = Customer::factory()->create();
        $order = Order::create(['customer_id' => $customer->id, 'status' => 'processing', 'total_price' => 1]);
        OrderItem::create(['order_id' => $order->id, 'artist_id' => $artist->id, 'quantity' => 1, 'unit_price' => 1, 'artist_profit' => 5]);

        $this->mock(WalletService::class)
            ->shouldReceive('holdOrderEarnings')
            ->andThrow(new \RuntimeException('boom'));

        $reported = [];
        $this->app->make(ExceptionHandler::class)
            ->reportable(function (\RuntimeException $e) use (&$reported) {
                $reported[] = $e->getMessage();

                return false;
            });

        $order->update(['status' => 'completed']);

        $this->assertSame(['boom'], $reported);
    }
}
