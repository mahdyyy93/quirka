<?php

namespace App\Models;

use Database\Factories\CatalogProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property array<int, string>|null $phone_models
 */
class CatalogProduct extends Model
{
    /** @use HasFactory<CatalogProductFactory> */
    use HasFactory;

    protected $fillable = [
        'printlet_id',
        'revision',
        'name',
        'description',
        'status',
        'requires_phone_model',
        'phone_models',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'requires_phone_model' => 'boolean',
            'phone_models' => 'array',
            'is_enabled' => 'boolean',
        ];
    }

    /**
     * @return HasMany<CatalogVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(CatalogVariant::class);
    }

    /**
     * @return HasMany<CatalogPrintArea, $this>
     */
    public function printAreas(): HasMany
    {
        return $this->hasMany(CatalogPrintArea::class);
    }

    /**
     * @return HasMany<Listing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /**
     * Whether artists can add a design to this product. It sells only once it is also sellable.
     */
    public function isOfferable(): bool
    {
        return $this->status === 'active';
    }

    /**
     * @param  Builder<CatalogProduct>  $query
     * @return Builder<CatalogProduct>
     */
    public function scopeOfferable($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Whether shoppers can buy listings on this product: an admin has approved it.
     */
    public function isSellable(): bool
    {
        return $this->is_enabled && $this->status === 'active';
    }

    /**
     * @param  Builder<CatalogProduct>  $query
     * @return Builder<CatalogProduct>
     */
    public function scopeSellable($query)
    {
        return $query->where('is_enabled', true)->where('status', 'active');
    }

    /**
     * Sellable products that have at least one live listing, so a shopper who picks one finds something.
     *
     * @param  Builder<CatalogProduct>  $query
     * @return Builder<CatalogProduct>
     */
    public function scopeInStorefront($query)
    {
        return $query->sellable()->whereIn('id', Listing::query()->live()->select('catalog_product_id'));
    }
}
