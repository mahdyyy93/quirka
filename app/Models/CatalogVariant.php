<?php

namespace App\Models;

use Database\Factories\CatalogVariantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property list<array{name: string, value: string, color_hex: string|null}>|null $options
 */
class CatalogVariant extends Model
{
    /** @use HasFactory<CatalogVariantFactory> */
    use HasFactory;

    protected $fillable = [
        'catalog_product_id',
        'printlet_id',
        'revision',
        'sku',
        'options',
        'label',
        'print_cost',
        'available',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'revision' => 'integer',
            'available' => 'boolean',
            'is_active' => 'boolean',
            'print_cost' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<CatalogProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(CatalogProduct::class, 'catalog_product_id');
    }

    /**
     * The label the catalog sync would give this variant: its option values ("XL / Black"), else the sku, else the id.
     *
     * @param  list<array{name: string, value: string, color_hex: string|null}>|null  $options
     */
    public static function defaultLabel(?array $options, ?string $sku, string $printletId): string
    {
        $values = array_values(array_filter(array_column($options ?? [], 'value'), fn ($value) => $value !== ''));

        return $values !== [] ? implode(' / ', $values) : ($sku ?? $printletId);
    }

    /**
     * The colour option's value, or an empty string for products without colours.
     */
    public function color(): string
    {
        $option = collect($this->options ?? [])->first(fn (array $option) => in_array(strtolower($option['name']), ['color', 'colour'], true));

        return (string) ($option['value'] ?? '');
    }

    public function isOrderable(): bool
    {
        return $this->is_active && $this->available;
    }
}
