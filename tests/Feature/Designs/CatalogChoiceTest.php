<?php

namespace Tests\Feature\Designs;

use App\Livewire\Admin\CatalogManager;
use App\Livewire\Admin\DesignModeration;
use App\Livewire\Admin\ListingCosts;
use App\Livewire\Artist\Designs\Manage;
use App\Models\CatalogCountry;
use App\Models\CatalogPrintArea;
use App\Models\CatalogProduct;
use App\Models\CatalogTechnique;
use App\Models\CatalogVariant;
use App\Models\Design;
use App\Models\Listing;
use App\Models\User;
use App\Services\Listings\ListingService;
use App\Services\Printlet\Catalog\CatalogSync;
use App\Services\Printlet\PrintletConfig;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogChoiceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Design $design;

    private CatalogProduct $product;

    private CatalogVariant $size;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->admin()->create();
        $this->design = Design::factory()->create(['user_id' => User::factory()->artist()->create()->id]);
        $this->product = CatalogProduct::factory()->create(['is_enabled' => false]);
        $this->size = CatalogVariant::factory()->create(['catalog_product_id' => $this->product->id]);
    }

    private function areaChoice(): array
    {
        $area = CatalogPrintArea::factory()->create(['catalog_product_id' => $this->product->id]);
        $technique = CatalogTechnique::factory()->create(['catalog_print_area_id' => $area->id, 'printlet_price' => 20]);

        return ['print_area_id' => $area->id, 'technique_id' => $technique->id, 'placement_preset' => $technique->placement_presets[0]];
    }

    private function listDesign(int $areas = 1): Listing
    {
        $chosen = array_map(fn () => $this->areaChoice(), range(1, $areas));

        return app(ListingService::class)->create($this->design, $this->product, $chosen);
    }

    private function saveSizeCost(float $cost, ?User $user = null)
    {
        return Livewire::actingAs($user ?? $this->admin)->test(CatalogManager::class)
            ->call('selectProduct', $this->product->id)
            ->set("costs.{$this->size->id}", $cost)
            ->call('saveCost', $this->size->id);
    }

    public function test_an_artist_adds_an_unapproved_product_which_sells_only_after_approval_and_a_cost(): void
    {
        $choice = $this->areaChoice();

        Livewire::actingAs($this->design->user)->test(Manage::class, ['design' => $this->design])
            ->assertSee('Needs approval')
            ->set('catalogProductId', $this->product->id)
            ->set("areas.{$choice['print_area_id']}.enabled", true)
            ->call('addListing')->assertHasNoErrors()
            ->assertSee('waiting for the shop to approve');

        $listing = $this->design->listings()->sole();
        $this->saveSizeCost(100)->assertHasNoErrors();

        $this->assertNotNull($listing->variants()->sole()->price);
        $this->get(route('shop.listing', $listing))->assertNotFound();
        Livewire::actingAs($this->admin)->test(DesignModeration::class)->assertSee('Needs product approval');
        Livewire::actingAs($this->admin)->test(CatalogManager::class)->assertSee('1 design waiting');

        Livewire::actingAs($this->admin)->test(CatalogManager::class)->call('toggleEnabled', $this->product->id);

        $this->get(route('shop.listing', $listing))->assertOk();
        $this->assertTrue(Design::onSale()->whereKey($this->design->id)->exists());
    }

    public function test_a_size_cost_prices_new_listings_but_never_overwrites_a_listing_cost(): void
    {
        $this->size->update(['print_cost' => 100]);
        $variant = $this->listDesign()->variants()->sole();
        $this->assertSame(['120.00', 'catalog'], [$variant->print_cost, $variant->cost_source]);

        $variant->update(['print_cost' => 130, 'cost_source' => 'manual']);
        $this->saveSizeCost(110);

        $this->assertSame('130.00', $variant->fresh()->print_cost);
    }

    public function test_each_print_area_adds_its_printing_price(): void
    {
        $this->size->update(['print_cost' => 100]);

        $this->assertSame('140.00', $this->listDesign(areas: 2)->variants()->sole()->print_cost);
    }

    public function test_an_admin_enters_the_printing_price_only_where_printlet_gives_none(): void
    {
        $this->size->update(['print_cost' => 100]);
        $listing = $this->listDesign();
        $technique = $listing->printAreas()->sole()->technique;
        $technique->update(['printlet_price' => 0]);
        $listing->variants()->update(['print_cost' => null, 'price' => null]);

        $catalog = Livewire::actingAs($this->admin)->test(CatalogManager::class)->call('selectProduct', $this->product->id)
            ->assertSee('No price from Printlet')
            ->set("printPrices.{$technique->id}", 0)
            ->call('savePrintPrice', $technique->id)
            ->assertHasNoErrors();

        $this->assertSame('100.00', $listing->variants()->sole()->print_cost);

        $technique->update(['printlet_price' => 30]);
        $catalog->call('savePrintPrice', $technique->id)->assertForbidden();
    }

    public function test_an_override_wins_until_the_admin_hands_it_back_to_the_catalog(): void
    {
        $this->size->update(['print_cost' => 100]);
        $variant = $this->listDesign()->variants()->sole();

        $page = Livewire::actingAs($this->admin)->test(ListingCosts::class)
            ->set('search', $this->design->title)
            ->set("costs.{$variant->id}", 150)
            ->call('save', $variant->id)
            ->assertHasNoErrors();
        $this->saveSizeCost(110);
        $this->assertSame(['150.00', 'manual'], [$variant->fresh()->print_cost, $variant->fresh()->cost_source]);

        $page->call('useCatalogCost', $variant->id);

        $this->assertSame(['130.00', 'catalog'], [$variant->fresh()->print_cost, $variant->fresh()->cost_source]);
        $this->assertNotNull($variant->fresh()->price);
    }

    public function test_only_catalog_managers_save_size_costs(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);

        $this->saveSizeCost(100, $manager)->assertForbidden();

        $this->assertNull($this->size->fresh()->print_cost);
    }

    public function test_a_catalog_sync_keeps_size_costs(): void
    {
        $this->size->update(['print_cost' => 100]);

        CatalogCountry::create(['printlet_id' => 'country-eg', 'revision' => 1, 'code' => 'EG', 'name' => 'Egypt', 'currency' => 'EGP']);
        $this->app->instance(PrintletConfig::class, new PrintletConfig('https://x.test', 'prnt_test_k'));

        app(CatalogSync::class)->syncProduct([
            'id' => $this->product->printlet_id, 'revision' => 2, 'name' => 'Poster', 'status' => 'active',
            'variants' => [['id' => $this->size->printlet_id, 'revision' => 2, 'available' => true]],
            'print_areas' => [['id' => 'area-1', 'revision' => 1, 'key' => 'front', 'name' => 'Front', 'techniques' => [[
                'id' => 'tech-1', 'revision' => 1, 'name' => 'DTF', 'placement_presets' => ['center'],
                'market_prices' => [['country_id' => 'other', 'amount' => '99.00'], ['country_id' => 'country-eg', 'amount' => '35.00']],
            ]]]],
        ]);

        $this->assertSame('100.00', $this->size->fresh()->print_cost);
        $this->assertSame('35.00', CatalogTechnique::where('printlet_id', 'tech-1')->sole()->printlet_price);
    }
}
