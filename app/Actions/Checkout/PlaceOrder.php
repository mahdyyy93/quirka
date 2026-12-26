<?php

namespace App\Actions\Checkout;

use App\Jobs\Printlet\SubmitOrderToPrintletJob;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PricingSetting;
use App\Services\Checkout\LinePricing;
use App\Services\Discounts\DiscountCodes;
use App\Services\Discounts\DiscountCodeUnavailable;
use App\Services\Discounts\DiscountResult;
use App\Services\Printlet\PrintletConfig;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates the local order (with frozen price breakdowns and fulfillment snapshots) from hydrated purchase
 * lines. Handing it to Printlet is a separate queued step (see Order::isPendingSubmission()), so placing
 * an order never depends on an external call. Safe to repeat: the same submit token returns the order
 * it already created.
 *
 * A discount code is checked again here, with its row locked, so the last use of a limited code cannot be
 * taken by two orders at once; if it no longer applies, nothing is created (DiscountCodeUnavailable).
 */
class PlaceOrder
{
    public function __construct(
        private readonly LinePricing $pricing,
        private readonly DiscountCodes $discounts,
    ) {}

    /**
     * @param  Collection<int, array<string, mixed>>  $items  hydrated lines (see CartHydrator::hydrate)
     * @param  array{payment_method: string, payment_reference?: ?string, submit_token: string, name: string, email: string, phone: string, address_line_1: string, city_id: string, notes?: ?string, discount_code?: ?string, referred_by_user_id?: ?int}  $details
     *
     * @throws DiscountCodeUnavailable
     */
    public function handle(Customer $customer, Collection $items, array $details): Order
    {
        $existing = Order::where('submit_token', $details['submit_token'])->where('customer_id', $customer->id)->first();

        if ($existing) {
            return $existing;
        }

        $cityName = config('shop.cities')[$details['city_id']];
        $paymentMethod = $details['payment_method'];
        $shipping = (float) config('shop.flat_shipping', 0);
        $itemTotal = (float) $items->sum('line_total');

        $order = DB::transaction(function () use ($customer, $items, $details, $shipping, $itemTotal, $paymentMethod, $cityName) {
            $discount = filled($details['discount_code'] ?? null)
                ? $this->discounts->apply((string) $details['discount_code'], $items, $customer, $details['phone'], lock: true)
                : null;
            $discountAmount = $discount !== null ? $discount->total : 0.00;

            $phoneChanged = $customer->phone !== $details['phone'];

            $customer->update([
                'phone' => $details['phone'],
                'phone_verified_at' => $phoneChanged ? null : $customer->phone_verified_at,
                'address' => $cityName.', '.$details['address_line_1'],
            ]);

            $order = Order::create([
                'customer_id' => $customer->id,
                'merchant_order_id' => (string) Str::uuid(),
                'submit_token' => $details['submit_token'],
                'status' => $paymentMethod === 'cod' ? 'pending_verification' : 'pending_payment',
                'total_price' => round($itemTotal - $discountAmount + $shipping, 2),
                'shipping_amount' => $shipping,
                'discount_code_id' => $discount?->code->id,
                'discount_code' => $discount?->code->code,
                'discount_amount' => $discountAmount,
                'payment_method' => $paymentMethod,
                // Payment is only ever confirmed by verification (WhatsApp code for COD, admin for transfers).
                'payment_status' => 'unpaid',
                'payment_reference' => $details['payment_reference'] ?? null,
                'notes' => $details['notes'] ?? null,
                'recipient' => [
                    'name' => $details['name'],
                    'email' => $details['email'],
                    'phone' => $details['phone'],
                    'address_line_1' => $details['address_line_1'],
                    'city' => $details['city_id'],
                    'city_name' => $cityName,
                    'country' => 'EG',
                ],
                'phone_verified_at' => $customer->hasVerifiedPhone($details['phone']) ? now() : null,
                'referred_by_user_id' => $details['referred_by_user_id'] ?? null,
            ]);

            $this->createItems($order, $items, $discount);

            return $order;
        });

        // COD orders go to Printlet straight away; Instapay waits for payment verification.
        if ($order->payment_method === 'cod' && app(PrintletConfig::class)->isConfigured()) {
            SubmitOrderToPrintletJob::dispatch($order->id)->afterCommit();
        }

        return $order;
    }

    /**
     * Snapshot each line with its frozen price breakdown, its share of any discount, and its fulfillment
     * configuration.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     */
    protected function createItems(Order $order, Collection $items, ?DiscountResult $discount = null): void
    {
        $settings = PricingSetting::current();
        $runId = (string) Str::uuid();

        foreach ($items->values() as $index => $item) {
            $variant = $item['variant'];
            $listing = $item['listing'];
            $design = $item['design'];

            $breakdown = $this->pricing->breakdown($item, $settings);
            $lineDiscount = $discount?->forLine(DiscountCodes::lineKey($item, $index)) ?? ['artist' => 0.00, 'platform' => 0.00];

            OrderItem::create([
                'order_id' => $order->id,
                'listing_id' => $listing->id,
                'listing_variant_id' => $variant->id,
                'design_id' => $design->id,
                'merchant_line_id' => 'line-'.$runId.'-'.$index,
                'artist_id' => $design->user_id,
                'quantity' => $item['quantity'],
                // The customer was charged the listing price; snapshot exactly that.
                'unit_price' => (float) $variant->price,
                'print_cost' => $breakdown['print_cost'],
                'artist_profit' => $breakdown['artist_profit'],
                'platform_cut' => $breakdown['platform_cut'],
                'platform_fixed_fee' => $breakdown['platform_fixed_fee'],
                'referral_bonus' => $breakdown['referral_bonus'],
                'artist_discount' => $lineDiscount['artist'],
                'platform_discount' => $lineDiscount['platform'],
                'customizations' => [
                    'title' => $item['title'],
                    'variant_label' => $item['variant_label'],
                    'sku' => $variant->catalogVariant->sku,
                    'phone_model' => $item['phone_model'],
                ],
                'printlet_configuration' => $this->configurationSnapshot($item),
            ]);
        }
    }

    /**
     * The exact catalog references a fulfillment submission will use, frozen at purchase time.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    protected function configurationSnapshot(array $item): array
    {
        $variant = $item['variant'];
        $listing = $item['listing'];
        $listing->loadMissing('printAreas.printArea', 'printAreas.technique');

        return [
            'variant' => [
                'id' => $variant->catalogVariant->printlet_id,
                'revision' => $variant->catalogVariant->revision,
            ],
            'phone_model' => $item['phone_model'],
            'print_areas' => $listing->printAreas->map(fn ($area) => [
                'print_area' => ['id' => $area->printArea->printlet_id, 'revision' => $area->printArea->revision],
                'technique' => ['id' => $area->technique->printlet_id, 'revision' => $area->technique->revision],
                'placement_preset' => $area->placement_preset,
            ])->all(),
            'design_id' => $item['design']->id,
        ];
    }
}
