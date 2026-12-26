<?php

namespace App\Models;

use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    protected $fillable = [
        'order_id',
        'listing_id',
        'listing_variant_id',
        'design_id',
        'merchant_line_id',
        'artist_id',
        'quantity',
        'unit_price',
        'print_cost',
        'artist_profit',
        'platform_cut',
        'platform_fixed_fee',
        'referral_bonus',
        'artist_discount',
        'platform_discount',
        'customizations',
        'printlet_configuration',
    ];

    protected $casts = [
        'customizations' => 'array',
        'printlet_configuration' => 'array',
        'unit_price' => 'decimal:2',
        'print_cost' => 'decimal:2',
        'artist_profit' => 'decimal:2',
        'platform_cut' => 'decimal:2',
        'platform_fixed_fee' => 'decimal:2',
        'referral_bonus' => 'decimal:2',
        'artist_discount' => 'decimal:2',
        'platform_discount' => 'decimal:2',
    ];

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Listing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /**
     * @return BelongsTo<ListingVariant, $this>
     */
    public function listingVariant(): BelongsTo
    {
        return $this->belongsTo(ListingVariant::class);
    }

    /**
     * @return BelongsTo<Design, $this>
     */
    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function artist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'artist_id');
    }

    /**
     * Human-readable line name from the checkout snapshot (survives listing deletion).
     */
    public function displayName(): string
    {
        return $this->customizations['title'] ?? 'Custom Item';
    }
}
