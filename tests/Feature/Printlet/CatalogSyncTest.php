<?php

namespace Tests\Feature\Printlet;

use App\Contracts\PrintletClient;
use App\Models\CatalogCountry;
use App\Models\CatalogProduct;
use App\Models\PrintletSyncCursor;
use App\Services\Printlet\Catalog\CatalogCityResolver;
use App\Services\Printlet\Catalog\CatalogSync;
use App\Services\Printlet\Data\CursorPage;
use App\Services\Printlet\PrintletConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakePrintletClient;
use Tests\TestCase;

class CatalogSyncTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, array<string, mixed>> */
    public array $details = [];

    public array $changes = [];

    private function bind(): void
    {
        $test = $this;

        $this->app->instance(PrintletClient::class, new class($test) extends FakePrintletClient
        {
            public function __construct(private CatalogSyncTest $test) {}

            public function listCatalogCountries(): array
            {
                return [['id' => 'country-eg', 'revision' => 1, 'code' => 'EG', 'name' => 'Egypt', 'currency' => 'EGP']];
            }

            public function listCatalogProducts(?string $countryId = null, ?string $query = null, ?string $after = null, int $limit = 50): CursorPage
            {
                $ids = array_keys($this->test->details);

                return $after === null && count($ids) > 1
                    ? new CursorPage([['id' => $ids[0]]], 'next', true)
                    : new CursorPage(array_map(fn ($id) => ['id' => $id], $after === null ? $ids : array_slice($ids, 1)), null, false);
            }

            public function getCatalogProduct(string $productId, ?string $countryId = null): array
            {
                return $this->test->details[$productId];
            }

            public function listCatalogChanges(?string $after = null, int $limit = 50): CursorPage
            {
                return new CursorPage($after === 'c1' ? $this->test->changes : [], 'c1', false);
            }

            public function listCatalogShippingMethods(string $countryId, ?string $cityId = null): array
            {
                return [['id' => 'sm-1', 'revision' => 1, 'name' => 'Standard', 'rates' => [['id' => 'r1', 'name' => 'Cairo', 'cities' => [['id' => 'city-cairo', 'name' => 'Cairo']], 'price_type' => 'flat', 'price' => []]]]];
            }
        });
        $this->app->instance(PrintletConfig::class, new PrintletConfig('https://x.test', 'prnt_test_k'));
    }

    private function detail(string $id, array $overrides = []): array
    {
        return array_merge([
            'id' => $id,
            'revision' => 1,
            'name' => 'Poster '.$id,
            'status' => 'active',
            'variants' => [['id' => $id.'-v1', 'revision' => 1, 'sku' => 'SKU-1', 'available' => true], ['id' => $id.'-v2', 'revision' => 1, 'sku' => null, 'available' => true]],
            'print_areas' => [['id' => 'front', 'revision' => 2, 'key' => 'front', 'name' => 'Front', 'techniques' => [['id' => $id.'-t1', 'revision' => 3, 'placement_presets' => ['center', 'top_left'], 'fill_mode' => 'cover']]]],
        ], $overrides);
    }

    public function test_full_sync_mirrors_products_variants_areas_and_techniques_across_pages(): void
    {
        $this->details = ['p1' => $this->detail('p1'), 'p2' => $this->detail('p2', ['requires_phone_model' => true, 'phone_models' => ['iPhone 15']])];
        $this->bind();

        $result = app(CatalogSync::class)->full();

        $this->assertSame(['products' => 2, 'variants' => 4], $result);
        $this->assertSame('EGP', CatalogCountry::firstOrFail()->currency);

        $p1 = CatalogProduct::where('printlet_id', 'p1')->firstOrFail();
        $this->assertFalse($p1->is_enabled);
        $this->assertSame(['SKU-1', 'p1-v2'], $p1->variants()->orderBy('id')->pluck('label')->all());
        $technique = $p1->printAreas->first()->techniques->first();
        $this->assertSame(['center', 'top_left'], $technique->placement_presets);
        $this->assertSame(3, $technique->revision);
        $this->assertSame(['iPhone 15'], CatalogProduct::where('printlet_id', 'p2')->firstOrFail()->phone_models);
        $this->assertDatabaseHas('catalog_shipping_methods', ['printlet_id' => 'sm-1']);
        $this->assertSame('c1', PrintletSyncCursor::get(CatalogSync::CHANGES_STREAM));
    }

    public function test_variants_are_labelled_from_their_options_and_relabelled_until_an_admin_edits_them(): void
    {
        $options = [['option_id' => 'o1', 'name' => 'Size', 'value_id' => 'v1', 'value' => 'XL', 'color_hex' => null], ['option_id' => 'o2', 'name' => 'Color', 'value_id' => 'v2', 'value' => 'Black', 'color_hex' => '#000000']];
        $this->details = ['p1' => $this->detail('p1', ['variants' => [
            ['id' => 'p1-v1', 'revision' => 1, 'sku' => 'SKU-1', 'available' => true],
            ['id' => 'p1-v2', 'revision' => 1, 'sku' => 'SKU-2', 'available' => true, 'options' => $options],
        ]])];
        $this->bind();
        app(CatalogSync::class)->full();

        $product = CatalogProduct::firstOrFail();
        $this->assertSame('XL / Black', $product->variants()->where('printlet_id', 'p1-v2')->value('label'));
        $this->assertSame(['name' => 'Color', 'value' => 'Black', 'color_hex' => '#000000'], $product->variants()->where('printlet_id', 'p1-v2')->firstOrFail()->options[1]);
        $product->variants()->where('printlet_id', 'p1-v2')->update(['label' => 'Extra large, black']);

        $this->details['p1']['variants'][0]['options'] = [['name' => 'Size', 'value' => 'A3']];
        app(CatalogSync::class)->full();

        $this->assertSame('A3', $product->variants()->where('printlet_id', 'p1-v1')->value('label'));
        $this->assertSame('Extra large, black', $product->variants()->where('printlet_id', 'p1-v2')->value('label'));
    }

    public function test_resync_keeps_admin_choices_and_deactivates_removed_variants_and_techniques(): void
    {
        $this->details = ['p1' => $this->detail('p1')];
        $this->bind();
        app(CatalogSync::class)->full();

        $product = CatalogProduct::firstOrFail();
        $product->update(['is_enabled' => true]);
        $product->variants()->where('printlet_id', 'p1-v1')->update(['label' => 'A4 / Black']);

        $this->details['p1'] = $this->detail('p1', [
            'revision' => 2,
            'variants' => [['id' => 'p1-v1', 'revision' => 2, 'sku' => 'SKU-1', 'available' => false]],
            'print_areas' => [['id' => 'front', 'revision' => 2, 'key' => 'front', 'name' => 'Front', 'techniques' => []]],
        ]);
        app(CatalogSync::class)->full();

        $product->refresh();
        $this->assertTrue($product->is_enabled);
        $this->assertSame(2, $product->revision);
        $kept = $product->variants()->where('printlet_id', 'p1-v1')->firstOrFail();
        $this->assertSame('A4 / Black', $kept->label);
        $this->assertFalse($kept->available);
        $this->assertFalse($product->variants()->where('printlet_id', 'p1-v2')->firstOrFail()->is_active);
        $this->assertFalse($product->printAreas->first()->techniques()->firstOrFail()->is_active);
        $this->assertSame(1, CatalogProduct::count());
    }

    public function test_incremental_changes_refetch_changed_products_and_advance_the_cursor(): void
    {
        $this->details = ['p1' => $this->detail('p1')];
        $this->bind();
        app(CatalogSync::class)->full();

        $this->details['p1'] = $this->detail('p1', ['name' => 'Renamed', 'revision' => 4]);
        $this->changes = [['id' => 'p1', 'entity_type' => 'product', 'revision' => 4, 'status' => 'active', 'updated_at' => 'now']];
        PrintletSyncCursor::put(CatalogSync::CHANGES_STREAM, 'c1');

        $result = app(CatalogSync::class)->changes();

        $this->assertSame(['changed_products' => 1, 'full_resync' => false], $result);
        $this->assertSame('Renamed', CatalogProduct::firstOrFail()->name);
    }

    public function test_unrecognised_change_types_trigger_a_full_resync(): void
    {
        $this->details = ['p1' => $this->detail('p1')];
        $this->bind();
        app(CatalogSync::class)->full();

        $this->details['p1'] = $this->detail('p1', ['name' => 'After shipping change']);
        $this->changes = [['id' => 'sm-1', 'entity_type' => 'shipping_method', 'revision' => 2, 'status' => 'active', 'updated_at' => 'now']];
        PrintletSyncCursor::put(CatalogSync::CHANGES_STREAM, 'c1');

        $this->assertTrue(app(CatalogSync::class)->changes()['full_resync']);
        $this->assertSame('After shipping change', CatalogProduct::firstOrFail()->name);
    }

    public function test_city_resolver_maps_names_to_synced_method_and_city_ids(): void
    {
        $this->details = ['p1' => $this->detail('p1')];
        $this->bind();
        app(CatalogSync::class)->full();

        $this->assertSame(['method_id' => 'sm-1', 'city_id' => 'city-cairo'], app(CatalogCityResolver::class)->resolve('cairo'));
        $this->assertNull(app(CatalogCityResolver::class)->resolve('Atlantis'));
    }
}
