<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<int, array<string, mixed>> $rates
 */
class CatalogShippingMethod extends Model
{
    protected $fillable = ['catalog_country_id', 'printlet_id', 'revision', 'name', 'description', 'delivery_time', 'rates'];

    protected function casts(): array
    {
        return ['rates' => 'array', 'revision' => 'integer'];
    }

    /**
     * @return BelongsTo<CatalogCountry, $this>
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(CatalogCountry::class, 'catalog_country_id');
    }
}
