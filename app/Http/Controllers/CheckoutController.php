<?php

namespace App\Http\Controllers;

use App\Jobs\Printlet\SubmitOrderToPrintletJob;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PricingSetting;
use App\Services\Cart;
use App\Services\PaymentService;
use App\Services\Pricing\PricingCalculator;
use App\Services\Printlet\PrintletConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Storefront checkout. Creates the local order only; handing it to Printlet for fulfillment is a
 * separate step (see Order::isPendingSubmission()) so a checkout never depends on an external call.
 */
class CheckoutController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    /**
     * Display the checkout view with cart contents and payment methods.
     */
    public function show(): View|RedirectResponse
    {
        $items = Cart::items();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        $paymentMethods = [
            'cod' => 'Cash on Delivery',
            'instapay' => 'Instapay Direct Transfer',
        ];
        $instapayConfig = config('services.instapay');
        $customer = Auth::user()?->customer;
        $submitToken = (string) Str::uuid();

        return view('checkout', compact('items', 'paymentMethods', 'instapayConfig', 'customer', 'submitToken'));
    }

    /**
     * Create the local order from the cart. Safe to submit twice: the same submit token returns
     * the order it already created.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $customer = $user?->customer;

        if (! $customer) {
            return redirect()->route('login')->with('error', 'Please log in to place an order.');
        }

        if ($request->input('payment_method') === 'cash_on_delivery') {
            $request->merge(['payment_method' => 'cod']);
        }

        $request->merge([
            'name' => $request->input('name', $user?->name),
            'email' => $request->input('email', $user?->email),
        ]);

        $validated = $request->validate([
            'payment_method' => 'required|string|in:cod,instapay',
            'payment_reference' => 'nullable|string|max:255',
            'submit_token' => 'required|uuid',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => ['required', 'string', 'max:50', 'regex:/^\+?[0-9][0-9\s\-]{7,}$/'],
            'address_line_1' => 'required|string|max:500',
            'city_id' => 'required|string|in:'.implode(',', array_keys(config('shop.cities', []))),
            'notes' => 'nullable|string|max:1000',
        ]);

        $existing = Order::where('submit_token', $validated['submit_token'])->where('customer_id', $customer->id)->first();
        if ($existing) {
            return redirect()->route('order.confirmation', $existing);
        }

        $items = Cart::items();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty or contains items that are no longer available.');
        }

        $cityName = config('shop.cities')[$validated['city_id']];
        $customer->update(['phone' => $validated['phone'], 'address' => $cityName.', '.$validated['address_line_1']]);

        $shipping = (float) config('shop.flat_shipping', 0);
        $itemTotal = (float) $items->sum('line_total');
        $paymentMethod = $validated['payment_method'];

        $order = DB::transaction(function () use ($customer, $items, $validated, $shipping, $itemTotal, $paymentMethod, $cityName) {
            $order = Order::create([
                'customer_id' => $customer->id,
                'merchant_order_id' => (string) Str::uuid(),
                'submit_token' => $validated['submit_token'],
                'status' => $paymentMethod === 'cod' ? 'pending_verification' : 'pending_payment',
                'total_price' => $itemTotal + $shipping,
                'shipping_amount' => $shipping,
                'payment_method' => $paymentMethod,
                // Payment is only ever confirmed by an explicit admin verification, never at checkout.
                'payment_status' => 'unpaid',
                'payment_reference' => $validated['payment_reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'recipient' => [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'address_line_1' => $validated['address_line_1'],
                    'city' => $validated['city_id'],
                    'city_name' => $cityName,
                    'country' => 'EG',
                ],
            ]);

            $this->createItems($order, $items);

            return $order;
        });

        Cart::clear();

        // COD orders go to Printlet straight away (verified afterwards); Instapay waits for payment verification.
        if ($order->payment_method === 'cod' && app(PrintletConfig::class)->isConfigured()) {
            SubmitOrderToPrintletJob::dispatch($order->id)->afterCommit();
        }

        $successMessage = match ($order->payment_method) {
            'instapay' => 'Order #'.$order->id.' placed successfully! Please complete your Instapay transfer below.',
            default => 'Order #'.$order->id.' placed successfully! Our team will contact you to verify your order before delivery.',
        };

        return redirect()->route('order.confirmation', $order)->with('success', $successMessage);
    }

    /**
     * Snapshot each cart line with its frozen price breakdown and fulfillment configuration.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     */
    protected function createItems(Order $order, Collection $items): void
    {
        $settings = PricingSetting::current();
        $calculator = app(PricingCalculator::class);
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

            $breakdown = $calculator->calculate(
                costsByVariantId: $costs,
                artistMinProfit: $artistMinProfit,
                artistMaxProfit: $artistMaxProfit,
                platformPercent: (float) $settings->platform_percent,
                platformFixedFeePerItem: (float) $settings->platform_fixed_fee_per_item,
                roundingStep: (float) $settings->rounding_step
            )[$variant->id] ?? null;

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
                'artist_profit' => $breakdown ? $breakdown->artistProfit : 0.00,
                'platform_cut' => $breakdown ? $breakdown->platformCut : 0.00,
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

    /**
     * Display order confirmation screen.
     */
    public function confirmation(Order $order): View
    {
        abort_if($order->customer_id !== Auth::user()?->customer?->id, 403);

        $order->load('items.design', 'customer');
        $instapayConfig = config('services.instapay');

        return view('order-confirmation', compact('order', 'instapayConfig'));
    }

    /**
     * Submit or update the customer's Instapay reference after order placement.
     */
    public function updatePaymentReference(Request $request, Order $order): RedirectResponse
    {
        abort_if($order->customer_id !== Auth::user()?->customer?->id, 403);

        $validated = $request->validate([
            'payment_reference' => 'required|string|max:255',
        ], [
            'payment_reference.required' => 'Please enter your Instapay reference number or sender name.',
        ]);

        $order->update([
            'payment_reference' => $validated['payment_reference'],
        ]);

        return redirect()->route('order.confirmation', $order)
            ->with('success', 'Your Instapay transfer reference has been received. Our team will verify it shortly.');
    }
}
