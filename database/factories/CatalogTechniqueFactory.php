<?php

namespace Database\Factories;

use App\Models\CatalogPrintArea;
use App\Models\CatalogTechnique;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CatalogTechnique>
 */
class CatalogTechniqueFactory extends Factory
{
    protected $model = CatalogTechnique::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'catalog_print_area_id' => CatalogPrintArea::factory(),
            'printlet_id' => fake()->uuid(),
            'revision' => 1,
            'name' => 'Digital print',
            'placement_presets' => ['center', 'top_center'],
            'fill_mode' => 'cover',
            'design_box' => null,
            'printlet_price' => null,
            'manual_price' => null,
            'is_active' => true,
        ];
    }
}
