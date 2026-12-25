<?php

namespace App\Models;

use Database\Factories\CatalogTechniqueFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<int, string>|null $placement_presets
 * @property array{width_cm?: int|float, height_cm?: int|float}|null $design_box
 */
class CatalogTechnique extends Model
{
    /** @use HasFactory<CatalogTechniqueFactory> */
    use HasFactory;

    /**
     * Placement presets Printlet defines for techniques.
     *
     * @var array<int, string>
     */
    public const PLACEMENT_PRESETS = [
        'top_left', 'top_center', 'top_right',
        'center_left', 'center', 'center_right',
        'bottom_left', 'bottom_center', 'bottom_right',
    ];

    protected $fillable = [
        'catalog_print_area_id',
        'printlet_id',
        'revision',
        'name',
        'placement_presets',
        'fill_mode',
        'design_box',
        'printlet_price',
        'manual_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'placement_presets' => 'array',
            'design_box' => 'array',
            'printlet_price' => 'decimal:2',
            'manual_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<CatalogPrintArea, $this>
     */
    public function printArea(): BelongsTo
    {
        return $this->belongsTo(CatalogPrintArea::class, 'catalog_print_area_id');
    }

    public function offersPlacementPreset(string $preset): bool
    {
        return in_array($preset, $this->placement_presets ?? [], true);
    }

    /**
     * Whether Printlet gives a printing price for our market (it sends 0.00 when it does not).
     */
    public function hasPrintletPrice(): bool
    {
        return $this->printlet_price !== null && (float) $this->printlet_price > 0;
    }

    /**
     * Printing price per unit: Printlet's when given, otherwise the admin's; null while neither exists.
     */
    public function printPrice(): ?float
    {
        if ($this->hasPrintletPrice()) {
            return (float) $this->printlet_price;
        }

        return $this->manual_price === null ? null : (float) $this->manual_price;
    }

    /** Printlet refuses artwork below this resolution at the printed size. */
    public const MINIMUM_DPI = 150;

    /**
     * Smallest artwork that prints sharply in this technique's design box.
     *
     * @return array{0: int, 1: int}|null width and height in pixels, or null when the catalog gives no box
     */
    public function minimumPixels(): ?array
    {
        $width = (float) ($this->design_box['width_cm'] ?? 0);
        $height = (float) ($this->design_box['height_cm'] ?? 0);

        if ($width <= 0 || $height <= 0) {
            return null;
        }

        return [(int) ceil($width / 2.54 * self::MINIMUM_DPI), (int) ceil($height / 2.54 * self::MINIMUM_DPI)];
    }
}
