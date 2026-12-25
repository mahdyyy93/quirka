<?php

namespace App\Models;

use Database\Factories\ListingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Listing extends Model
{
    /** @use HasFactory<ListingFactory> */
    use HasFactory;

    protected $fillable = [
        'design_id',
        'catalog_product_id',
        'slug',
        'is_active',
        'print_check_error',
        'artist_min_profit',
        'artist_max_profit',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'artist_min_profit' => 'decimal:2',
            'artist_max_profit' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Listing $listing) {
            if (empty($listing->slug)) {
                $listing->slug = static::generateUniqueSlug($listing);
            }
        });
    }

    public static function generateUniqueSlug(Listing $listing): string
    {
        $design = Design::find($listing->design_id);
        $product = CatalogProduct::find($listing->catalog_product_id);
        $base = Str::slug(trim(($design->title ?? 'design').' '.($product->name ?? 'product'))) ?: 'listing';
        $slug = $base;
        $counter = 1;

        while (static::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Deleted designs stay reachable; visibility is decided by Design::isOnSale().
     *
     * @return BelongsTo<Design, $this>
     */
    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class)->withTrashed();
    }

    /**
     * @return BelongsTo<CatalogProduct, $this>
     */
    public function catalogProduct(): BelongsTo
    {
        return $this->belongsTo(CatalogProduct::class);
    }

    /**
     * @return HasMany<ListingPrintArea, $this>
     */
    public function printAreas(): HasMany
    {
        return $this->hasMany(ListingPrintArea::class);
    }

    /**
     * @return HasMany<ListingVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ListingVariant::class);
    }

    /**
     * A listing is sold only while Printlet has not refused to print it, its design is approved and printable, its catalog product is
     * enabled and it has at least one purchasable variant.
     */
    public function isLive(): bool
    {
        return $this->is_active
            && $this->print_check_error === null
            && $this->design->isOnSale()
            && $this->design->isFulfillable()
            && $this->catalogProduct->isSellable()
            && $this->variants->contains(fn (ListingVariant $variant) => $variant->isPurchasable());
    }

    /**
     * @param  Builder<Listing>  $query
     * @return Builder<Listing>
     */
    public function scopeLive($query)
    {
        return $query->where('is_active', true)
            ->whereNull('print_check_error')
            ->whereIn('design_id', Design::query()->approved()->whereNull('deactivated_at')->select('id'))
            ->whereIn('catalog_product_id', CatalogProduct::query()->sellable()->select('id'))
            ->whereIn('id', ListingVariant::query()->purchasable()->select('listing_id'));
    }

    /**
     * Resolves the effective [min, max] artist profit: listing override, then the artist's profile,
     * then the global floor/ceiling.
     *
     * @return array{0: float, 1: float}
     */
    public function effectiveArtistProfitRange(): array
    {
        if ($this->artist_min_profit !== null && $this->artist_max_profit !== null) {
            return [(float) $this->artist_min_profit, (float) $this->artist_max_profit];
        }

        $profile = $this->design->user?->artistPricingProfile;
        if ($profile) {
            return [(float) $profile->artist_min_profit, (float) $profile->artist_max_profit];
        }

        $settings = PricingSetting::current();

        return [(float) $settings->artist_profit_floor, (float) $settings->artist_profit_ceiling];
    }
}
