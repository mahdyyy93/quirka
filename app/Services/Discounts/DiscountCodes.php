<?php

namespace App\Services\Discounts;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\PricingSetting;
use App\Services\Checkout\LinePricing;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Decides whether a code can be used for a set of purchase lines and, if so, what it takes off.
 *
 * Uses are counted from orders that were not cancelled, so a cancelled order gives its use back. The
 * per-customer limit counts the customer's own orders and any placed from the same phone number.
 */
class DiscountCodes
{
    /** The session key a code entered at checkout or arriving in a `?code=` link is kept under. */
    public const SESSION_KEY = 'checkout.discount_code';

    public function __construct(
        private readonly DiscountCalculator $calculator,
        private readonly LinePricing $pricing,
    ) {}

    /**
     * @param  Collection<int, array<string, mixed>>  $items  hydrated lines (see CartHydrator::hydrate)
     * @param  bool  $lock  lock the code row (inside a transaction) so the last use cannot be taken twice
     *
     * @throws DiscountCodeUnavailable
     */
    public function apply(string $input, Collection $items, ?Customer $customer = null, ?string $phone = null, bool $lock = false): DiscountResult
    {
        $normalized = DiscountCode::normalize($input);
        $query = DiscountCode::where('code', $normalized);

        if ($lock) {
            $query->lockForUpdate();
        }

        $code = $normalized === '' ? null : $query->first();

        if (! $code || ! $code->is_active) {
            throw new DiscountCodeUnavailable(__('The code :code is not valid.', ['code' => $normalized]));
        }

        if (($code->starts_at && $code->starts_at->isFuture()) || ($code->ends_at && $code->ends_at->isPast())) {
            throw new DiscountCodeUnavailable(__('The code :code is not active right now.', ['code' => $code->code]));
        }

        $subtotal = (float) $items->sum('line_total');
        if ($code->min_order_amount !== null && $subtotal < (float) $code->min_order_amount) {
            throw new DiscountCodeUnavailable(__('The code :code needs an order of at least EGP :amount.', [
                'code' => $code->code,
                'amount' => number_format((float) $code->min_order_amount, 2),
            ]));
        }

        if ($code->max_redemptions !== null && $this->redemptions($code) >= $code->max_redemptions) {
            throw new DiscountCodeUnavailable(__('The code :code has been fully used.', ['code' => $code->code]));
        }

        if (($customer || $phone) && $this->redemptionsBy($code, $customer, $phone) >= $code->max_per_customer) {
            throw new DiscountCodeUnavailable(__('You have already used the code :code.', ['code' => $code->code]));
        }

        $result = $this->calculator->calculate($code, $this->lines($items));

        if ($result->total <= 0) {
            throw new DiscountCodeUnavailable($code->isArtistCode()
                ? __('The code :code only applies to designs by :artist.', ['code' => $code->code, 'artist' => $code->artist()->value('name') ?? __('its artist')])
                : __('The code :code does not apply to these items.', ['code' => $code->code]));
        }

        return $result;
    }

    /**
     * The code kept in the session, applied to these lines for the checkout summary. A code that no longer
     * applies is dropped from the session and its reason returned instead.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     * @return array{result: ?DiscountResult, error: ?string}
     */
    public function preview(Collection $items, ?Customer $customer): array
    {
        $code = session(self::SESSION_KEY);

        if (! is_string($code) || $code === '') {
            return ['result' => null, 'error' => null];
        }

        try {
            return ['result' => $this->apply($code, $items, $customer, $customer?->phone), 'error' => null];
        } catch (DiscountCodeUnavailable $e) {
            session()->forget(self::SESSION_KEY);

            return ['result' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * Orders, sales after discount and discount given per code, counting orders that were not cancelled.
     *
     * @param  EloquentCollection<int, DiscountCode>  $codes
     * @return array<int, array{orders: int, sales: float, discount: float}>
     */
    public function usage(EloquentCollection $codes): array
    {
        if ($codes->isEmpty()) {
            return [];
        }

        return Order::query()
            ->toBase()
            ->whereIn('discount_code_id', $codes->modelKeys())
            ->where('status', '!=', OrderStatus::CANCELLED->value)
            ->groupBy('discount_code_id')
            ->selectRaw('discount_code_id, COUNT(*) as orders, SUM(total_price - shipping_amount) as sales, SUM(discount_amount) as discount')
            ->get()
            ->mapWithKeys(fn ($row) => [(int) $row->discount_code_id => [
                'orders' => (int) $row->orders,
                'sales' => (float) $row->sales,
                'discount' => (float) $row->discount,
            ]])
            ->all();
    }

    /**
     * Orders placed with the code that were not cancelled.
     */
    public function redemptions(DiscountCode $code): int
    {
        return Order::where('discount_code_id', $code->id)
            ->where('status', '!=', OrderStatus::CANCELLED->value)
            ->count();
    }

    private function redemptionsBy(DiscountCode $code, ?Customer $customer, ?string $phone): int
    {
        return Order::where('discount_code_id', $code->id)
            ->where('status', '!=', OrderStatus::CANCELLED->value)
            ->where(function ($query) use ($customer, $phone) {
                if ($customer) {
                    $query->orWhere('customer_id', $customer->id);
                }

                if ($phone) {
                    $query->orWhereIn('customer_id', Customer::where('phone', $phone)->select('id'));
                }
            })
            ->count();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     * @return list<DiscountLine>
     */
    private function lines(Collection $items): array
    {
        $settings = PricingSetting::current();

        return array_values($items->values()->map(function (array $item, int $index) use ($settings): DiscountLine {
            $breakdown = $this->pricing->breakdown($item, $settings);
            $quantity = (int) $item['quantity'];

            return new DiscountLine(
                key: self::lineKey($item, $index),
                artistId: $item['design']->user_id,
                lineTotal: (float) $item['line_total'],
                artistCapacity: $breakdown['artist_profit'] * $quantity,
                platformCapacity: ($breakdown['platform_cut'] + $breakdown['platform_fixed_fee']) * $quantity,
            );
        })->all());
    }

    /**
     * The key a line's discount is filed under in a DiscountResult.
     *
     * @param  array<string, mixed>  $item
     */
    public static function lineKey(array $item, int $index): string
    {
        return 'line-'.$index.'-'.($item['key'] ?? '');
    }
}
