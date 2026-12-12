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
     * Whether artists can currently create listings on this product.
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
}
