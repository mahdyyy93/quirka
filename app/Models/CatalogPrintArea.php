<?php

namespace App\Models;

use Database\Factories\CatalogPrintAreaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogPrintArea extends Model
{
    /** @use HasFactory<CatalogPrintAreaFactory> */
    use HasFactory;

    protected $fillable = [
        'catalog_product_id',
        'printlet_id',
        'revision',
        'key',
        'name',
    ];

    protected function casts(): array
    {
        return ['revision' => 'integer'];
    }

    /**
     * @return BelongsTo<CatalogProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(CatalogProduct::class, 'catalog_product_id');
    }

    /**
     * @return HasMany<CatalogTechnique, $this>
     */
    public function techniques(): HasMany
    {
        return $this->hasMany(CatalogTechnique::class);
    }
}
