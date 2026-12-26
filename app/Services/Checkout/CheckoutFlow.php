<?php

namespace App\Services\Checkout;

use App\Actions\Checkout\PlaceOrder;
use App\Models\Customer;
use App\Models\User;
use App\Services\Auth\CodeThrottledException;
use App\Services\Auth\PhoneVerification;
use App\Services\Cart;
use App\Services\Cart\CartHydrator;
use App\Services\Discounts\DiscountCodes;
use App\Services\Discounts\DiscountCodeUnavailable;
use App\Services\Referrals\ReferralAttribution;
use App\Services\WhatsApp\Exceptions\WhatsAppException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * The tail of every checkout (cart checkout and "Order now"): a cash-on-delivery order from a phone the
 * customer has not proven yet waits for a WhatsApp code before anything is created; otherwise, or once the
 * code is entered, the account (for a guest) and the order are created.
 *
 * A pending checkout lives in the session under {@see self::SESSION_KEY}:
 * - source: "cart" or "order_now"
 * - details: validated delivery and payment fields (phone in E.164)
 * - line: the single purchase line for "order_now"
 * - account: name and email of the guest account to create, or null when signed in
 *
 * A discount code in the details is checked before a WhatsApp code is sent, and again (authoritatively)
 * when the order is placed; if it stopped applying in between, no order is placed and the customer is sent
 * back to review the new total.
 */
class CheckoutFlow
{
    public const SESSION_KEY = 'checkout.pending';

    public const SOURCE_CART = 'cart';

    public const SOURCE_ORDER_NOW = 'order_now';

    public const ORDER_NOW_LINE_KEY = 'order_now.line';

    public function __construct(
        private readonly PhoneVerification $phones,
        private readonly PlaceOrder $placeOrder,
        private readonly CartHydrator $hydrator,
        private readonly DiscountCodes $discounts,
        private readonly ReferralAttribution $referrals,
    ) {}

    /**
     * @param  array{source: string, details: array<string, mixed>, line?: ?array<string, mixed>, account?: ?array{name: string, email: string}}  $pending
     */
    public function begin(Request $request, array $pending): RedirectResponse
    {
        $details = $pending['details'];
        $customer = Auth::user()?->customer;

        if (filled($details['discount_code'] ?? null)) {
            try {
                $this->discounts->apply($details['discount_code'], $this->items($pending), $customer, $details['phone']);
            } catch (DiscountCodeUnavailable $e) {
                $request->session()->forget(DiscountCodes::SESSION_KEY);

                throw ValidationException::withMessages(['discount_code' => $e->getMessage()]);
            }
        }

        $needsCode = $details['payment_method'] === 'cod'
            && ! ($customer && $customer->hasVerifiedPhone($details['phone']));

        if (! $needsCode) {
            return $this->complete($request, $pending, phoneJustVerified: false);
        }

        if (! $this->phones->isAvailable()) {
            throw ValidationException::withMessages([
                'payment_method' => __('We can\'t confirm cash-on-delivery orders right now. Please pay by Instapay or try again later.'),
            ]);
        }

        $this->sendCode($request, $details['phone']);

        $request->session()->put(self::SESSION_KEY, $pending);

        return redirect()->route('checkout.verify-phone');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function pending(Request $request): ?array
    {
        $pending = $request->session()->get(self::SESSION_KEY);

        return is_array($pending) ? $pending : null;
    }

    public function resend(Request $request): void
    {
        $pending = $this->pending($request);

        if ($pending !== null) {
            $this->sendCode($request, $pending['details']['phone'], 'code');
        }
    }

    /**
     * Check the WhatsApp code for the pending checkout and, when it matches, place the order.
     */
    public function verify(Request $request, string $code): RedirectResponse
    {
        $pending = $this->pending($request);

        if ($pending === null) {
            return redirect()->route('cart.index')->with('error', 'Your checkout session expired. Please try again.');
        }

        if (! $this->phones->verify($pending['details']['phone'], $code)) {
            throw ValidationException::withMessages(['code' => __('That code is wrong or has expired.')]);
        }

        $request->session()->forget(self::SESSION_KEY);

        return $this->complete($request, $pending, phoneJustVerified: true);
    }

    /**
     * @param  array<string, mixed>  $pending
     */
    private function complete(Request $request, array $pending, bool $phoneJustVerified): RedirectResponse
    {
        $details = $pending['details'];
        $source = $pending['source'];

        $items = $this->items($pending);

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty or contains items that are no longer available.');
        }

        $customer = isset($pending['account'])
            ? $this->createGuestAccount($request, $pending['account'])
            : Auth::user()?->customer;

        if (! $customer instanceof Customer) {
            return redirect()->route('login')->with('error', 'Please log in to place an order.');
        }

        if ($phoneJustVerified) {
            $customer->update(['phone' => $details['phone'], 'phone_verified_at' => now()]);
        }

        $details['referred_by_user_id'] = $this->referrals->referrerIdFor($request, $customer);

        try {
            $order = $this->placeOrder->handle($customer, $items, $details);
        } catch (DiscountCodeUnavailable $e) {
            $request->session()->forget(DiscountCodes::SESSION_KEY);

            return redirect()->route($source === self::SOURCE_CART ? 'checkout.show' : 'order-now.show')
                ->withInput(Arr::except($details, ['discount_code', 'submit_token']))
                ->with('error', $e->getMessage().' '.__('Your order was not placed. Please check the new total and place it again.'));
        }

        $request->session()->forget(DiscountCodes::SESSION_KEY);

        if ($source === self::SOURCE_CART) {
            Cart::clear();
        } else {
            $request->session()->forget(self::ORDER_NOW_LINE_KEY);
        }

        $message = match ($order->payment_method) {
            'instapay' => 'Order #'.$order->id.' placed successfully! Please complete your Instapay transfer below.',
            default => $order->phone_verified_at
                ? 'Order #'.$order->id.' placed successfully! Your phone is confirmed, so we are sending it to production.'
                : 'Order #'.$order->id.' placed successfully! Our team will contact you to verify your order before delivery.',
        };

        return redirect()->route('order.confirmation', $order)->with('success', $message);
    }

    /**
     * @param  array<string, mixed>  $pending
     * @return Collection<int, array<string, mixed>>
     */
    private function items(array $pending): Collection
    {
        if ($pending['source'] === self::SOURCE_CART) {
            return Cart::items();
        }

        $line = $pending['line'] ?? null;

        return is_array($line) ? $this->orderNowItems($line) : new Collection;
    }

    /**
     * Hydrate a stored "Order now" line; empty when it is no longer purchasable.
     *
     * @param  array<string, mixed>  $line
     * @return Collection<int, array<string, mixed>>
     */
    public function orderNowItems(array $line): Collection
    {
        $variantId = (int) $line['listing_variant_id'];
        $phoneModel = isset($line['phone_model']) ? (string) $line['phone_model'] : null;
        $key = CartHydrator::lineKey($variantId, $phoneModel);

        return $this->hydrator->hydrate([$key => [
            'key' => $key,
            'listing_variant_id' => $variantId,
            'quantity' => CartHydrator::clampQuantity((int) $line['quantity']),
            'phone_model' => $phoneModel,
        ]]);
    }

    /**
     * @param  array{name: string, email: string}  $account
     */
    private function createGuestAccount(Request $request, array $account): Customer
    {
        if (User::where('email', $account['email'])->exists()) {
            throw ValidationException::withMessages([
                'email' => __('This email already has a Quirka account. Please sign in to continue.'),
            ]);
        }

        $customer = DB::transaction(function () use ($account) {
            $user = User::create(['name' => $account['name'], 'email' => $account['email']]);
            $user->assignSingleRole('customer');

            return Customer::create([
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ]);
        });

        Auth::login($customer->user);
        $request->session()->regenerate();

        return $customer;
    }

    private function sendCode(Request $request, string $phone, string $errorField = 'phone'): void
    {
        try {
            $this->phones->send($phone, $request->ip());
        } catch (CodeThrottledException $e) {
            throw ValidationException::withMessages([
                $errorField => __('Too many codes requested for this number. Try again in :minutes minutes.', ['minutes' => (int) ceil($e->retryAfterSeconds / 60)]),
            ]);
        } catch (WhatsAppException $e) {
            Log::warning('WhatsApp verification code failed', ['code' => $e->errorCode, 'status' => $e->httpStatus]);

            throw ValidationException::withMessages([
                $errorField => __('We couldn\'t send a WhatsApp message to this number. Check it is on WhatsApp, or pay by Instapay.'),
            ]);
        }
    }
}
