<?php

namespace App\Actions\Checkout;

use App\Jobs\Printlet\SubmitOrderToPrintletJob;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PricingSetting;
use App\Services\Pricing\PricingCalculator;
use App\Services\Printlet\PrintletConfig;
use App\Services\Referrals\ReferralTiers;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates the local order (with frozen price breakdowns and fulfillment snapshots) from hydrated purchase
 * lines. Handing it to Printlet is a separate queued step (see Order::isPendingSubmission()), so placing
 * an order never depends on an external call. Safe to repeat: the same submit token returns the order
 * it already created.
 */
class PlaceOrder
{
    public function __construct(
        private readonly PricingCalculator $calculator,
        private readonly ReferralTiers $referralTiers,
    ) {}

    /**
     * @param  Collection<int, array<string, mixed>>  $items  hydrated lines (see CartHydrator::hydrate)
     * @param  array{payment_method: string, payment_reference?: ?string, submit_token: string, name: string, email: string, phone: string, address_line_1: string, city_id: string, notes?: ?string, referred_by_user_id?: ?int}  $details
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
                'total_price' => $itemTotal + $shipping,
                'shipping_amount' => $shipping,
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

            $this->createItems($order, $items);

            return $order;
        });

        // COD orders go to Printlet straight away; Instapay waits for payment verification.
        if ($order->payment_method === 'cod' && app(PrintletConfig::class)->isConfigured()) {
            SubmitOrderToPrintletJob::dispatch($order->id)->afterCommit();
        }

        return $order;
    }

    /**
     * Snapshot each line with its frozen price breakdown and fulfillment configuration.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     */
    protected function createItems(Order $order, Collection $items): void
    {
        $settings = PricingSetting::current();
        $runId = (string) Str::uuid();

        foreach ($items->values() as $index => $item) {
            $variant = $item['variant'];
            $listing = $item['listing'];
            $design = $item['design'];

            [$artistMinProfit, $artistMaxProfit] = $listing->effectiveArtistProfitRange();

            // Interpolate across every costed sibling variant, matching RepriceListing.
            $costs = $listing->variants()
                ->whereNotNull('print_cost')
                ->pluck('print_cost', 'id')
                ->map(fn ($cost) => (float) $cost)
                ->all();

            $breakdown = $this->calculator->calculate(
                costsByVariantId: $costs,
                artistMinProfit: $artistMinProfit,
                artistMaxProfit: $artistMaxProfit,
                platformPercent: (float) $settings->platform_percent,
                platformFixedFeePerItem: (float) $settings->platform_fixed_fee_per_item,
                roundingStep: (float) $settings->rounding_step
            )[$variant->id] ?? null;

            // A referral tier moves part of the platform percentage cut to the artist; the price is unchanged.
            $referralBonus = $breakdown && $design->user
                ? $this->referralTiers->bonusFor(
                    $breakdown->printCost,
                    $breakdown->artistProfit,
                    (float) $settings->platform_percent,
                    $this->referralTiers->waiveFor($design->user),
                )
                : 0.00;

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
                'print_cost' => $breakdown ? $breakdown->printCost : (float) $variant->print_cost,
                'artist_profit' => $breakdown ? round($breakdown->artistProfit + $referralBonus, 2) : 0.00,
                'platform_cut' => $breakdown ? round($breakdown->platformCut - $referralBonus, 2) : 0.00,
                'referral_bonus' => $referralBonus,
                'platform_fixed_fee' => $breakdown ? $breakdown->platformFixedFee : (float) $settings->platform_fixed_fee_per_item,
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
