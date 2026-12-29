<?php

namespace Tests\Feature\Artists;

use App\Mail\ArtistFirstSale;
use App\Mail\ArtistSalesSummary;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ArtistSaleEmailTest extends TestCase
{
    use RefreshDatabase;

    private User $artist;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->artist = User::factory()->create(['role' => 'artist']);
    }

    /**
     * An unpaid order with one line per [artist, artist_profit, quantity, artist_discount].
     *
     * @param  array<int, array{0: User, 1: float, 2?: int, 3?: float}>  $lines
     */
    private function placeOrder(array $lines, string $paymentMethod = 'instapay'): Order
    {
        $customer = Customer::factory()->create(['name' => 'Buyer Person', 'phone' => '+201099988877']);

        $order = Order::create([
            'customer_id' => $customer->id,
            'status' => $paymentMethod === 'cod' ? 'pending_verification' : 'pending_payment',
            'total_price' => 300.00,
            'payment_method' => $paymentMethod,
            'payment_status' => 'unpaid',
            'recipient' => ['name' => 'Buyer Person', 'phone' => '+201099988877', 'address_line_1' => '12 Secret St', 'city_name' => 'Giza'],
        ]);

        foreach ($lines as $index => $line) {
            OrderItem::create([
                'order_id' => $order->id,
                'artist_id' => $line[0]->id,
                'quantity' => $line[2] ?? 1,
                'unit_price' => 200.00,
                'print_cost' => 100.00,
                'artist_profit' => $line[1],
                'platform_cut' => 20.00,
                'artist_discount' => $line[3] ?? 0.00,
                'customizations' => ['title' => 'Design '.$index, 'variant_label' => 'A3'],
            ]);
        }

        return $order;
    }

    private function confirm(Order $order, string $status = 'paid'): void
    {
        $order->update(['payment_status' => $status]);
    }

    public function test_an_artists_first_confirmed_sale_is_emailed_at_once(): void
    {
        $order = $this->placeOrder([[$this->artist, 40.00]]);

        $this->confirm($order);

        Mail::assertQueued(ArtistFirstSale::class, fn (ArtistFirstSale $mail) => $mail->hasTo($this->artist->email)
            && $mail->items->pluck('id')->all() == $order->items()->pluck('id')->all());
        $this->assertNotNull($order->items()->sole()->artist_notified_at);
    }

    public function test_a_verified_cod_order_counts_as_a_sale(): void
    {
        $order = $this->placeOrder([[$this->artist, 40.00]], 'cod');

        $this->confirm($order, 'verified');

        Mail::assertQueued(ArtistFirstSale::class, 1);
    }

    public function test_an_unconfirmed_order_sends_nothing(): void
    {
        $this->placeOrder([[$this->artist, 40.00]]);

        Mail::assertNotQueued(ArtistFirstSale::class);
        $this->artisan('artists:send-sale-summaries')->assertSuccessful();
        Mail::assertNotQueued(ArtistSalesSummary::class);
    }

    public function test_a_second_payment_status_change_does_not_send_the_first_sale_email_again(): void
    {
        $order = $this->placeOrder([[$this->artist, 40.00]], 'cod');

        $this->confirm($order, 'verified');
        $this->confirm($order, 'paid');

        Mail::assertQueued(ArtistFirstSale::class, 1);
    }

    public function test_later_sales_wait_for_the_daily_summary(): void
    {
        $this->confirm($this->placeOrder([[$this->artist, 40.00]]));
        $second = $this->placeOrder([[$this->artist, 30.00, 2, 5.00]]);

        $this->confirm($second);

        Mail::assertQueued(ArtistFirstSale::class, 1);
        $this->assertNull($second->items()->sole()->artist_notified_at);
    }

    public function test_the_daily_summary_lists_each_artists_new_sales_with_their_earnings(): void
    {
        $other = User::factory()->create(['role' => 'artist']);
        $this->confirm($this->placeOrder([[$this->artist, 40.00], [$other, 10.00]]));
        $this->confirm($this->placeOrder([[$this->artist, 30.00, 2, 5.00], [$other, 25.00]]));
        $this->confirm($this->placeOrder([[$this->artist, 20.00]]));

        $this->artisan('artists:send-sale-summaries')->assertSuccessful();

        Mail::assertQueued(ArtistSalesSummary::class, 2);
        Mail::assertQueued(ArtistSalesSummary::class, function (ArtistSalesSummary $mail) {
            return $mail->hasTo($this->artist->email)
                && $mail->items->count() === 2
                && $mail->items->every(fn (OrderItem $item) => $item->artist_id === $this->artist->id)
                && $mail->envelope()->subject === 'You made 3 sales today: 75.00 EGP earned';
        });
        $this->assertSame(0, OrderItem::whereNull('artist_notified_at')->count());
    }

    public function test_no_summary_is_sent_without_new_sales(): void
    {
        $this->confirm($this->placeOrder([[$this->artist, 40.00]]));
        $this->confirm($this->placeOrder([[$this->artist, 30.00]]));

        $this->artisan('artists:send-sale-summaries')->assertSuccessful();
        $this->artisan('artists:send-sale-summaries')->assertSuccessful();

        Mail::assertQueued(ArtistSalesSummary::class, 1);
    }

    public function test_a_sale_cancelled_before_the_summary_is_left_out(): void
    {
        $this->confirm($this->placeOrder([[$this->artist, 40.00]]));
        $cancelled = $this->placeOrder([[$this->artist, 30.00]]);
        $this->confirm($cancelled);
        $cancelled->update(['status' => 'cancelled']);

        $this->artisan('artists:send-sale-summaries')->assertSuccessful();

        Mail::assertNotQueued(ArtistSalesSummary::class);
    }

    public function test_each_artist_in_a_first_order_gets_their_own_email_without_buyer_details(): void
    {
        $other = User::factory()->create(['role' => 'artist']);
        $order = $this->placeOrder([[$this->artist, 40.00], [$other, 10.00]]);

        $this->confirm($order);

        Mail::assertQueued(ArtistFirstSale::class, 2);
        Mail::assertQueued(ArtistFirstSale::class, function (ArtistFirstSale $mail) {
            if (! $mail->hasTo($this->artist->email)) {
                return false;
            }

            $html = $mail->render();

            return $mail->items->count() === 1
                && str_contains($html, 'Design 0')
                && str_contains($html, 'Giza')
                && str_contains($html, '?ref='.$this->artist->fresh()->referral_code)
                && ! str_contains($html, 'Buyer Person')
                && ! str_contains($html, '99988877')
                && ! str_contains($html, 'Secret St');
        });
    }

    public function test_a_founding_artists_first_sale_email_announces_their_free_sample(): void
    {
        config(['shop.whatsapp_contact' => '01012345678']);
        $this->artist->forceFill(['founding_artist_at' => now()])->save();

        $this->confirm($this->placeOrder([[$this->artist, 40.00]]));

        Mail::assertQueued(ArtistFirstSale::class, function (ArtistFirstSale $mail) {
            $html = $mail->render();

            return str_contains($html, 'Your free printed sample is on us.') && str_contains($html, 'https://wa.me/201012345678');
        });
    }

    public function test_other_artists_first_sale_email_does_not_mention_a_free_sample(): void
    {
        $this->confirm($this->placeOrder([[$this->artist, 40.00]]));

        Mail::assertQueued(ArtistFirstSale::class, fn (ArtistFirstSale $mail) => ! str_contains($mail->render(), 'free printed sample'));
    }

    public function test_the_migration_treats_already_paid_lines_as_reported(): void
    {
        $order = $this->placeOrder([[$this->artist, 40.00]]);
        $order->updateQuietly(['payment_status' => 'paid']);
        $migration = require database_path('migrations/2026_12_29_120406_add_artist_notified_at_to_order_items_table.php');
        $migration->down();

        $migration->up();

        $this->assertNotNull($order->items()->sole()->artist_notified_at);
        $this->artisan('artists:send-sale-summaries')->assertSuccessful();
        Mail::assertNotQueued(ArtistSalesSummary::class);
    }
}
