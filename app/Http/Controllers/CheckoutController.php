<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutDetailsRequest;
use App\Models\Order;
use App\Services\Cart;
use App\Services\Checkout\CheckoutFlow;
use App\Services\Discounts\DiscountCodes;
use App\Services\Discounts\DiscountCodeUnavailable;
use App\Support\EgyptianPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Storefront cart checkout. Orders are created by PlaceOrder (local only; Printlet submission is queued),
 * through CheckoutFlow, which asks first-time cash-on-delivery phones for a WhatsApp code.
 */
class CheckoutController extends Controller
{
    /**
     * Display the checkout view with cart contents and payment methods.
     */
    public function show(DiscountCodes $discounts): View|RedirectResponse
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
        ['result' => $discount, 'error' => $discountError] = $discounts->preview($items, $customer);
        $checkoutSource = CheckoutFlow::SOURCE_CART;

        return view('checkout', compact('items', 'paymentMethods', 'instapayConfig', 'customer', 'submitToken', 'discount', 'discountError', 'checkoutSource'));
    }

    /**
     * Check a discount code against the cart (or the "Order now" line) and keep it for the checkout summary.
     * The form's other fields are kept so nothing typed is lost.
     */
    public function applyDiscount(Request $request, CheckoutFlow $flow, DiscountCodes $discounts): RedirectResponse
    {
        $validated = $request->validate([
            'discount_code' => ['required', 'string', 'max:32'],
            'checkout_source' => ['required', 'in:'.CheckoutFlow::SOURCE_CART.','.CheckoutFlow::SOURCE_ORDER_NOW],
        ]);

        $source = $validated['checkout_source'];
        $redirect = redirect()->route($source === CheckoutFlow::SOURCE_CART ? 'checkout.show' : 'order-now.show')
            ->withInput($request->except(['_token', 'submit_token', 'discount_code', 'checkout_source']));

        $items = $source === CheckoutFlow::SOURCE_CART
            ? Cart::items()
            : $flow->orderNowItems((array) $request->session()->get(CheckoutFlow::ORDER_NOW_LINE_KEY, []));

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        $customer = Auth::user()?->customer;

        try {
            $result = $discounts->apply($validated['discount_code'], $items, $customer, $customer?->phone);
        } catch (DiscountCodeUnavailable $e) {
            $request->session()->forget(DiscountCodes::SESSION_KEY);

            return $redirect->withErrors(['discount_code' => $e->getMessage()]);
        }

        $request->session()->put(DiscountCodes::SESSION_KEY, $result->code->code);

        return $redirect->with('success', 'Code '.$result->code->code.' applied: EGP '.number_format($result->total, 2).' off.');
    }

    public function removeDiscount(Request $request): RedirectResponse
    {
        $request->session()->forget(DiscountCodes::SESSION_KEY);

        $source = $request->input('checkout_source') === CheckoutFlow::SOURCE_ORDER_NOW ? 'order-now.show' : 'checkout.show';

        return redirect()->route($source)->withInput($request->except(['_token', 'submit_token', 'discount_code', 'checkout_source']));
    }

    /**
     * Place the cart as an order. A cash-on-delivery order from a phone the customer has not verified
     * yet first goes through a WhatsApp code (see CheckoutFlow).
     */
    public function store(CheckoutDetailsRequest $request, CheckoutFlow $flow): RedirectResponse
    {
        $customer = Auth::user()?->customer;

        if (! $customer) {
            return redirect()->route('login')->with('error', 'Please log in to place an order.');
        }

        // A repeated submit returns the order the first one created.
        $existing = $customer->orders()->where('submit_token', $request->input('submit_token'))->first();
        if ($existing) {
            return redirect()->route('order.confirmation', $existing);
        }

        if (Cart::items()->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty or contains items that are no longer available.');
        }

        return $flow->begin($request, [
            'source' => CheckoutFlow::SOURCE_CART,
            'details' => $request->details(),
        ]);
    }

    /**
     * The WhatsApp code step of a pending checkout.
     */
    public function showPhoneVerification(Request $request, CheckoutFlow $flow): View|RedirectResponse
    {
        $pending = $flow->pending($request);

        if ($pending === null) {
            return redirect()->route('cart.index');
        }

        return view('checkout-verify-phone', ['phone' => EgyptianPhone::display($pending['details']['phone']), 'pending' => $pending]);
    }

    public function verifyPhone(Request $request, CheckoutFlow $flow): RedirectResponse
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:12']]);

        return $flow->verify($request, preg_replace('/\D/', '', $validated['code']) ?? '');
    }

    public function resendPhoneCode(Request $request, CheckoutFlow $flow): RedirectResponse
    {
        $flow->resend($request);

        return redirect()->route('checkout.verify-phone')->with('status', 'We sent you a new code on WhatsApp.');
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
