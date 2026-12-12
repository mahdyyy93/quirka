<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingPrintArea extends Model
{
    protected $fillable = [
        'listing_id',
        'catalog_print_area_id',
        'catalog_technique_id',
        'placement_preset',
    ];

    /**
     * @return BelongsTo<Listing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /**
     * @return BelongsTo<CatalogPrintArea, $this>
     */
    public function printArea(): BelongsTo
    {
        return $this->belongsTo(CatalogPrintArea::class, 'catalog_print_area_id');
    }

    /**
     * @return BelongsTo<CatalogTechnique, $this>
     */
    public function technique(): BelongsTo
    {
        return $this->belongsTo(CatalogTechnique::class, 'catalog_technique_id');
    }
}
