<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogCountry extends Model
{
    protected $fillable = ['printlet_id', 'revision', 'code', 'name', 'currency'];

    /**
     * @return HasMany<CatalogShippingMethod, $this>
     */
    public function shippingMethods(): HasMany
    {
        return $this->hasMany(CatalogShippingMethod::class);
    }
}
