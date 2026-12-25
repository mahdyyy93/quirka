<?php

namespace App\Models;

use Database\Factories\ListingVariantFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ListingVariant extends Model
{
    /** @use HasFactory<ListingVariantFactory> */
    use HasFactory;

    public const COST_SOURCE_MANUAL = 'manual';

    public const COST_SOURCE_CATALOG = 'catalog';

    public const COST_SOURCE_QUOTE_PROBE = 'quote_probe';

    protected $fillable = [
        'listing_id',
        'catalog_variant_id',
        'print_cost',
        'price',
        'artist_profit',
        'platform_cut',
        'platform_fixed_fee',
        'cost_source',
        'cost_quoted_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'print_cost' => 'decimal:2',
            'price' => 'decimal:2',
            'artist_profit' => 'decimal:2',
            'platform_cut' => 'decimal:2',
            'platform_fixed_fee' => 'decimal:2',
            'cost_quoted_at' => 'immutable_datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Listing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /**
     * @return BelongsTo<CatalogVariant, $this>
     */
    public function catalogVariant(): BelongsTo
    {
        return $this->belongsTo(CatalogVariant::class);
    }

    /**
     * @return HasOne<ListingPreview, $this>
     */
    public function preview(): HasOne
    {
        return $this->hasOne(ListingPreview::class);
    }

    public function isPurchasable(): bool
    {
        return $this->is_active
            && $this->price !== null
            && (float) $this->price > 0
            && $this->catalogVariant->isOrderable();
    }

    /**
     * @param  Builder<ListingVariant>  $query
     * @return Builder<ListingVariant>
     */
    public function scopePurchasable($query)
    {
        return $query->where('is_active', true)
            ->where('price', '>', 0)
            ->whereHas('catalogVariant', fn ($q) => $q->where('is_active', true)->where('available', true));
    }
}
