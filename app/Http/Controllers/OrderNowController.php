<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutDetailsRequest;
use App\Models\User;
use App\Services\Cart\PurchaseLine;
use App\Services\Checkout\CheckoutFlow;
use App\Services\Discounts\DiscountCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * "Order now": buy one listing line straight from its page, without the cart. Guests enter their name and
 * email with the delivery details, pay cash on delivery, and prove their phone with a WhatsApp code; only
 * then is their account created and the order placed (see CheckoutFlow).
 */
class OrderNowController extends Controller
{
    public function start(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'listing_variant_id' => 'required|integer',
            'quantity' => 'required|integer|min:1|max:99',
            'phone_model' => 'nullable|string|max:100',
        ]);

        $purchase = PurchaseLine::resolve((int) $validated['listing_variant_id'], $validated['phone_model'] ?? null);

        if (! $purchase->isValid()) {
            return back()->with('error', $purchase->error);
        }

        $request->session()->put(CheckoutFlow::ORDER_NOW_LINE_KEY, [
            'listing_variant_id' => $purchase->variant->id,
            'quantity' => (int) $validated['quantity'],
            'phone_model' => $purchase->phoneModel,
        ]);

        return redirect()->route('order-now.show');
    }

    public function show(Request $request, CheckoutFlow $flow, DiscountCodes $discounts): View|RedirectResponse
    {
        $items = $this->items($request, $flow);

        if ($items->isEmpty()) {
            return redirect()->route('shop.index')->with('error', 'That item is no longer available.');
        }

        $user = Auth::user();
        ['result' => $discount, 'error' => $discountError] = $discounts->preview($items, $user?->customer);

        return view('checkout', [
            'items' => $items,
            'paymentMethods' => $user
                ? ['cod' => 'Cash on Delivery', 'instapay' => 'Instapay Direct Transfer']
                : ['cod' => 'Cash on Delivery'],
            'instapayConfig' => config('services.instapay'),
            'customer' => $user?->customer,
            'submitToken' => (string) Str::uuid(),
            'formAction' => route('order-now.store'),
            'discount' => $discount,
            'discountError' => $discountError,
            'checkoutSource' => CheckoutFlow::SOURCE_ORDER_NOW,
        ]);
    }

    public function store(CheckoutDetailsRequest $request, CheckoutFlow $flow): RedirectResponse
    {
        if ($this->items($request, $flow)->isEmpty()) {
            return redirect()->route('shop.index')->with('error', 'That item is no longer available.');
        }

        $details = $request->details();
        $user = $request->user();

        if ($user && ! $user->customer) {
            return redirect()->route('login')->with('error', 'Please log in with a customer account to order.');
        }

        if (! $user && User::where('email', $details['email'])->exists()) {
            $request->session()->put('url.intended', route('order-now.show'));

            throw ValidationException::withMessages([
                'email' => __('This email already has a Quirka account. Sign in to finish your order.'),
            ]);
        }

        return $flow->begin($request, [
            'source' => CheckoutFlow::SOURCE_ORDER_NOW,
            'details' => $details,
            'line' => $request->session()->get(CheckoutFlow::ORDER_NOW_LINE_KEY),
            'account' => $user ? null : ['name' => $details['name'], 'email' => $details['email']],
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function items(Request $request, CheckoutFlow $flow): Collection
    {
        $line = $request->session()->get(CheckoutFlow::ORDER_NOW_LINE_KEY);

        return is_array($line) ? $flow->orderNowItems($line) : new Collection;
    }
}
