<?php

namespace Database\Seeders;

use App\Models\CatalogProduct;
use App\Models\CatalogTechnique;
use Illuminate\Database\Seeder;

/**
 * Development-only sample catalog. These are NOT real Printlet ids; real catalog rows come from
 * the Printlet sync in the integration phase.
 */
class CatalogSampleSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            'sample-framed-poster' => ['Framed poster', ['A4 / Black frame', 'A3 / Black frame', 'A3 / White frame'], false],
            'sample-t-shirt' => ['T-shirt', ['S', 'M', 'L', 'XL'], false],
            'sample-mug' => ['Ceramic mug', ['11oz'], false],
            'sample-phone-case' => ['Phone case', ['Snap case'], true],
        ];

        foreach ($products as $id => [$name, $variants, $phone]) {
            $product = CatalogProduct::updateOrCreate(['printlet_id' => $id], [
                'name' => $name,
                'is_enabled' => true,
                'requires_phone_model' => $phone,
                'phone_models' => $phone ? ['iPhone 15', 'Galaxy S24'] : null,
            ]);

            foreach ($variants as $i => $label) {
                $product->variants()->updateOrCreate(['printlet_id' => "{$id}-v{$i}"], ['label' => $label, 'sku' => strtoupper("{$id}-{$i}")]);
            }

            $area = $product->printAreas()->updateOrCreate(['printlet_id' => "{$id}-front"], ['key' => 'front', 'name' => 'Front']);
            $area->techniques()->updateOrCreate(['printlet_id' => "{$id}-print"], [
                'name' => 'Digital print',
                'placement_presets' => CatalogTechnique::PLACEMENT_PRESETS,
                'fill_mode' => 'cover',
            ]);
        }
    }
}
