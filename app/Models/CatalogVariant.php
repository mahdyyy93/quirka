<?php

namespace App\Models;

use Database\Factories\CatalogVariantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatalogVariant extends Model
{
    /** @use HasFactory<CatalogVariantFactory> */
    use HasFactory;

    protected $fillable = [
        'catalog_product_id',
        'printlet_id',
        'revision',
        'sku',
        'label',
        'available',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'available' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<CatalogProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(CatalogProduct::class, 'catalog_product_id');
    }

    public function isOrderable(): bool
    {
        return $this->is_active && $this->available;
    }
}
