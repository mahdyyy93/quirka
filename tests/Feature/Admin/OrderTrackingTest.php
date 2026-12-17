<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Mail\OrderStatusUpdated;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function orderFor(User $customerUser, OrderStatus $status = OrderStatus::PROCESSING, array $attributes = []): Order
    {
        $customer = Customer::factory()->create(['user_id' => $customerUser->id, 'email' => $customerUser->email]);

        return Order::create(array_merge([
            'customer_id' => $customer->id,
            'status' => $status,
            'total_price' => 100,
            'payment_status' => 'paid',
        ], $attributes));
    }

    public function test_an_admin_saves_and_clears_tracking_details(): void
    {
        $order = $this->orderFor(User::factory()->customer()->create());
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patchJson(route('orders.update-tracking', $order), [
            'carrier' => 'Bosta',
            'tracking_number' => 'BO-123',
            'tracking_url' => 'https://bosta.example/track/BO-123',
        ])->assertOk();

        $order->refresh();
        $this->assertSame(['Bosta', 'BO-123', 'https://bosta.example/track/BO-123'], [$order->carrier, $order->tracking_number, $order->tracking_url]);

        $this->actingAs($admin)->patchJson(route('orders.update-tracking', $order), [])->assertOk();
        $this->assertNull($order->fresh()->tracking_number);
    }

    public function test_tracking_links_must_be_http_urls(): void
    {
        $order = $this->orderFor(User::factory()->customer()->create());

        foreach (['javascript:alert(1)', 'not a url', 'ftp://host/file'] as $badUrl) {
            $this->actingAs(User::factory()->admin()->create())
                ->patchJson(route('orders.update-tracking', $order), ['tracking_url' => $badUrl])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('tracking_url');
        }
    }

    public function test_only_staff_with_the_status_permission_can_edit_tracking(): void
    {
        $order = $this->orderFor(User::factory()->customer()->create());

        foreach ([User::factory()->customer()->create(), User::factory()->artist()->create()] as $user) {
            $this->actingAs($user)->patchJson(route('orders.update-tracking', $order), ['tracking_number' => 'X'])->assertForbidden();
        }

        $this->assertNull($order->fresh()->tracking_number);
    }

    public function test_the_shipped_email_carries_the_tracking_number_and_the_customer_sees_it(): void
    {
        Mail::fake();
        $customerUser = User::factory()->customer()->create();
        $order = $this->orderFor($customerUser, OrderStatus::IN_PRODUCTION, [
            'carrier' => 'Bosta',
            'tracking_number' => 'BO-123',
            'tracking_url' => 'https://bosta.example/track/BO-123',
        ]);

        $order->update(['status' => OrderStatus::SHIPPED]);

        Mail::assertQueued(OrderStatusUpdated::class, fn (OrderStatusUpdated $mail) => $mail->statusKey === 'shipped' && $mail->trackingNumber === 'BO-123');

        $this->actingAs($customerUser)->get(route('order.confirmation', $order))
            ->assertOk()
            ->assertSee('BO-123')
            ->assertSee('Bosta')
            ->assertSee('https://bosta.example/track/BO-123', false);
    }

    public function test_the_orders_page_offers_printlet_actions_only_to_those_allowed_to_use_them(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Pay Printlet from wallet')
            ->assertSee('Cancel order')
            ->assertSee('Save tracking');

        $manager = User::factory()->create(['role' => 'manager']);
        $this->actingAs($manager)->get(route('orders.index'))
            ->assertOk()
            ->assertDontSee('Pay Printlet from wallet')
            ->assertDontSee('Cancel order');
    }
}
