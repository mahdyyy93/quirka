<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStatusAndRevenueTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = User::factory()->admin()->create();
    }

    private function order(OrderStatus $status, array $attributes = []): Order
    {
        return Order::create(array_merge([
            'customer_id' => Customer::factory()->create()->id,
            'status' => $status,
            'total_price' => 100,
            'payment_status' => 'paid',
        ], $attributes));
    }

    private function item(Order $order, User $artist, float $unitPrice, float $artistProfit, float $platformCut): void
    {
        OrderItem::create([
            'order_id' => $order->id,
            'artist_id' => $artist->id,
            'quantity' => 2,
            'unit_price' => $unitPrice,
            'print_cost' => 50,
            'artist_profit' => $artistProfit,
            'platform_cut' => $platformCut,
        ]);
    }

    public function test_admin_can_move_an_order_forward_but_not_backwards_or_out_of_a_final_state(): void
    {
        $order = $this->order(OrderStatus::PROCESSING);

        $this->actingAs($this->admin)->patchJson(route('orders.update-status', $order), ['status' => 'shipped'])->assertOk();
        $this->assertSame(OrderStatus::SHIPPED, $order->fresh()->status);

        $this->actingAs($this->admin)->patchJson(route('orders.update-status', $order), ['status' => 'processing'])->assertStatus(422);
        $this->assertSame(OrderStatus::SHIPPED, $order->fresh()->status);

        $cancelled = $this->order(OrderStatus::CANCELLED);
        $this->actingAs($this->admin)->patchJson(route('orders.update-status', $cancelled), ['status' => 'delivered'])->assertStatus(422);
        $this->assertSame(OrderStatus::CANCELLED, $cancelled->fresh()->status);
    }

    public function test_a_delivered_order_cannot_be_cancelled_from_the_status_endpoint(): void
    {
        $order = $this->order(OrderStatus::DELIVERED);

        $this->actingAs($this->admin)->patchJson(route('orders.update-status', $order), ['status' => 'cancelled'])->assertStatus(422);

        $this->assertSame(OrderStatus::DELIVERED, $order->fresh()->status);
    }

    public function test_an_order_already_with_printlet_must_be_cancelled_through_the_cancel_action(): void
    {
        $order = $this->order(OrderStatus::PROCESSING, ['printlet_order_id' => 'po_1']);

        $this->actingAs($this->admin)->patchJson(route('orders.update-status', $order), ['status' => 'cancelled'])
            ->assertStatus(422)
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'Cancel action'));

        $this->assertSame(OrderStatus::PROCESSING, $order->fresh()->status);
    }

    public function test_repeating_the_current_status_is_a_harmless_no_op(): void
    {
        $order = $this->order(OrderStatus::SHIPPED);

        $this->actingAs($this->admin)->patchJson(route('orders.update-status', $order), ['status' => 'shipped'])->assertOk();

        $this->assertSame(OrderStatus::SHIPPED, $order->fresh()->status);
    }

    public function test_revenue_report_counts_only_delivered_and_completed_orders_inside_the_date_range(): void
    {
        $artist = User::factory()->artist()->create(['name' => 'Counted Artist']);
        $other = User::factory()->artist()->create(['name' => 'Excluded Artist']);

        $this->item($this->order(OrderStatus::DELIVERED, ['delivered_at' => '2026-12-10 12:00:00']), $artist, 100, 30, 10);
        $this->item($this->order(OrderStatus::COMPLETED, ['delivered_at' => '2026-12-20 12:00:00']), $artist, 200, 60, 20);
        $this->item($this->order(OrderStatus::CANCELLED), $other, 999, 999, 999);
        $this->item($this->order(OrderStatus::IN_PRODUCTION), $other, 999, 999, 999);
        $this->item($this->order(OrderStatus::DELIVERED, ['delivered_at' => '2025-01-01 12:00:00']), $other, 999, 999, 999);

        $response = $this->actingAs($this->admin)->get(route('revenue-report.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))->assertOk();

        $totals = $response->viewData('totals');
        $this->assertEquals(600.00, (float) $totals->gross_sales); // (100 + 200) × quantity 2
        $this->assertEquals(180.00, (float) $totals->total_artist_profit);
        $this->assertEquals(60.00, (float) $totals->total_platform_cut);
        $this->assertSame(['Counted Artist'], $response->viewData('artistPayouts')->pluck('artist_name')->all());

        $everything = $this->actingAs($this->admin)->get(route('revenue-report.index'))->assertOk();
        $this->assertEquals(600.00 + 2 * 999, (float) $everything->viewData('totals')->gross_sales);
    }

    public function test_revenue_report_rejects_an_inverted_date_range(): void
    {
        $this->actingAs($this->admin)->get(route('revenue-report.index', ['from' => '2026-12-31', 'to' => '2026-12-01']))
            ->assertSessionHasErrors('to');
    }
}
