<?php

namespace Tests\Feature\Designs;

use App\Models\CatalogPrintArea;
use App\Models\CatalogProduct;
use App\Models\CatalogTechnique;
use App\Models\CatalogVariant;
use App\Models\Design;
use App\Models\PricingSetting;
use App\Services\Listings\ListingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ListingServiceTest extends TestCase
{
    use RefreshDatabase;

    private CatalogProduct $product;

    private CatalogPrintArea $area;

    private CatalogTechnique $technique;

    protected function setUp(): void
    {
        parent::setUp();

        PricingSetting::current();
        $this->product = CatalogProduct::factory()->create();
        CatalogVariant::factory()->count(2)->create(['catalog_product_id' => $this->product->id]);
        CatalogVariant::factory()->inactive()->create(['catalog_product_id' => $this->product->id]);
        $this->area = CatalogPrintArea::factory()->create(['catalog_product_id' => $this->product->id]);
        $this->technique = CatalogTechnique::factory()->create(['catalog_print_area_id' => $this->area->id, 'placement_presets' => ['center']]);
    }

    /**
     * @return array<int, array{print_area_id: int, technique_id: int, placement_preset: string}>
     */
    private function areas(string $preset = 'center'): array
    {
        return [['print_area_id' => $this->area->id, 'technique_id' => $this->technique->id, 'placement_preset' => $preset]];
    }

    public function test_creating_a_listing_adds_areas_and_a_variant_per_active_catalog_variant(): void
    {
        $listing = app(ListingService::class)->create(Design::factory()->create(), $this->product, $this->areas());

        $this->assertCount(1, $listing->printAreas);
        $this->assertSame('center', $listing->printAreas->first()->placement_preset);
        $this->assertCount(2, $listing->variants);
        $this->assertNull($listing->variants->first()->price);
    }

    public function test_only_placement_presets_offered_by_the_technique_are_accepted(): void
    {
        $this->expectException(ValidationException::class);

        app(ListingService::class)->create(Design::factory()->create(), $this->product, $this->areas('bottom_right'));
    }

    public function test_area_and_technique_must_belong_to_the_product(): void
    {
        $foreignArea = CatalogPrintArea::factory()->create();
        $foreignTechnique = CatalogTechnique::factory()->create(['catalog_print_area_id' => $foreignArea->id]);

        $this->expectException(ValidationException::class);

        app(ListingService::class)->create(Design::factory()->create(), $this->product, [
            ['print_area_id' => $foreignArea->id, 'technique_id' => $foreignTechnique->id, 'placement_preset' => 'center'],
        ]);
    }

    public function test_at_least_one_print_area_is_required(): void
    {
        $this->expectException(ValidationException::class);

        app(ListingService::class)->create(Design::factory()->create(), $this->product, []);
    }

    public function test_profit_outside_the_platform_limits_is_rejected_server_side(): void
    {
        $settings = PricingSetting::current();
        $design = Design::factory()->create();

        foreach ([
            [(float) $settings->artist_profit_floor - 1, (float) $settings->artist_profit_floor + 5],
            [(float) $settings->artist_profit_floor, (float) $settings->artist_profit_ceiling + 1],
            [50.0, 40.0],
        ] as [$min, $max]) {
            try {
                app(ListingService::class)->create($design, $this->product, $this->areas(), $min, $max);
                $this->fail("Profit range {$min}-{$max} should be rejected.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('profit', $e->errors());
            }
        }

        $this->assertSame(0, $design->listings()->count());
    }

    public function test_a_design_cannot_be_listed_twice_on_the_same_product_or_on_a_disabled_product(): void
    {
        $design = Design::factory()->create();
        app(ListingService::class)->create($design, $this->product, $this->areas());

        try {
            app(ListingService::class)->create($design, $this->product, $this->areas());
            $this->fail('Duplicate listing should be rejected.');
        } catch (ValidationException) {
        }

        $this->product->update(['is_enabled' => false]);
        $this->expectException(ValidationException::class);
        app(ListingService::class)->create(Design::factory()->create(), $this->product, $this->areas());
    }
}
