<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PrintletStatus;
use App\Observers\OrderObserver;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy([OrderObserver::class])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'merchant_order_id',
        'submit_token',
        'recipient',
        'phone_verified_at',
        'printlet_submitted_at',
        'printlet_resource_version',
        'printlet_payment_status',
        'submission_error',
        'status',
        'total_price',
        'shipping_amount',
        'discount_code_id',
        'discount_code',
        'discount_amount',
        'payment_method',
        'payment_status',
        'notes',
        'payment_reference',
        'printlet_order_id',
        'printlet_quote_id',
        'printlet_status',
        'cod_reference',
        'tracking_number',
        'carrier',
        'tracking_url',
        'delivered_at',
        'referred_by_user_id',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'printlet_status' => PrintletStatus::class,
        'total_price' => 'decimal:2',
        'shipping_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'delivered_at' => 'datetime',
        'printlet_submitted_at' => 'datetime',
        'recipient' => 'array',
        'phone_verified_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * The artist whose referral link brought this buyer, if any.
     *
     * @return BelongsTo<User, $this>
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }

    /**
     * @return BelongsTo<DiscountCode, $this>
     */
    public function discountCode(): BelongsTo
    {
        return $this->belongsTo(DiscountCode::class)->withTrashed();
    }

    /**
     * What the items cost before the discount and shipping.
     */
    public function itemsSubtotal(): float
    {
        return round((float) $this->total_price - (float) $this->shipping_amount + (float) $this->discount_amount, 2);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Local orders wait here until the Printlet integration submits them for fulfillment.
     */
    public function isPendingSubmission(): bool
    {
        return $this->printlet_order_id === null && $this->printlet_submitted_at === null;
    }
}
