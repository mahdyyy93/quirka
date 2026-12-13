<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PrintletStatus;
use App\Observers\OrderObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy([OrderObserver::class])]
class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'merchant_order_id',
        'submit_token',
        'recipient',
        'printlet_submitted_at',
        'printlet_resource_version',
        'printlet_payment_status',
        'submission_error',
        'status',
        'total_price',
        'shipping_amount',
        'payment_method',
        'payment_status',
        'notes',
        'payment_reference',
        'printlet_order_id',
        'printlet_quote_id',
        'printlet_status',
        'cod_reference',
        'delivered_at',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'printlet_status' => PrintletStatus::class,
        'total_price' => 'decimal:2',
        'shipping_amount' => 'decimal:2',
        'delivered_at' => 'datetime',
        'printlet_submitted_at' => 'datetime',
        'recipient' => 'array',
    ];

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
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
