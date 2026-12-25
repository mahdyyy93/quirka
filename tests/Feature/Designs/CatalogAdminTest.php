<?php

namespace Tests\Feature\Designs;

use App\Livewire\Admin\CatalogManager;
use App\Livewire\Admin\DesignModeration;
use App\Livewire\Admin\ListingCosts;
use App\Models\CatalogProduct;
use App\Models\ListingVariant;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesListings;
use Tests\TestCase;

class CatalogAdminTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_admin_can_create_and_enable_a_catalog_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)->test(CatalogManager::class)
            ->set('printletId', 'opaque-id-1')
            ->set('name', 'Tote bag')
            ->call('createProduct')
            ->assertHasNoErrors();

        $product = CatalogProduct::where('printlet_id', 'opaque-id-1')->firstOrFail();
        $this->assertFalse($product->is_enabled);

        Livewire::actingAs($admin)->test(CatalogManager::class)->call('toggleEnabled', $product->id);
        $this->assertTrue($product->fresh()->is_enabled);
    }

    public function test_managers_can_view_the_catalog_but_not_change_it(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $product = CatalogProduct::factory()->create();

        Livewire::actingAs($manager)->test(CatalogManager::class)->assertOk();
        Livewire::actingAs($manager)->test(CatalogManager::class)->call('toggleEnabled', $product->id)->assertForbidden();
        Livewire::actingAs($manager)->test(ListingCosts::class)->assertForbidden();
    }

    public function test_artists_cannot_open_the_catalog_admin(): void
    {
        $artist = User::factory()->artist()->create();

        $this->actingAs($artist)->get(route('catalog.index'))->assertForbidden();
        $this->actingAs($artist)->get(route('listing-costs.index'))->assertForbidden();
    }

    public function test_setting_a_cost_prices_the_listing_from_the_pricing_engine(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$listing, [$variant]] = $this->makeLiveListing([['A4', 100, 0]], null, ['artist_min_profit' => 30, 'artist_max_profit' => 60]);
        ListingVariant::whereKey($variant->id)->update(['print_cost' => null, 'price' => null]);

        Livewire::actingAs($admin)->test(ListingCosts::class)
            ->set("costs.{$variant->id}", '120')
            ->call('save', $variant->id)
            ->assertHasNoErrors();

        $variant->refresh();
        $this->assertEquals(120.00, (float) $variant->print_cost);
        $this->assertGreaterThan(150.00, (float) $variant->price);
        $this->assertSame(ListingVariant::COST_SOURCE_MANUAL, $variant->cost_source);
        $this->assertTrue($listing->fresh()->isLive());
    }

    public function test_moderation_warns_about_approved_designs_until_a_variant_is_priced(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$listing, $variants] = $this->makeLiveListing();
        $variants[0]->update(['print_cost' => null, 'price' => null]);

        Livewire::actingAs($admin)->test(DesignModeration::class)
            ->assertSee('Needs print cost')
            ->assertSee($listing->design->title);

        $variants[0]->update(['print_cost' => 100, 'price' => 155]);

        Livewire::actingAs($admin)->test(DesignModeration::class)->assertDontSee('Needs print cost');
    }

    public function test_product_list_can_be_filtered_by_enabled_state(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        CatalogProduct::factory()->create(['name' => 'Enabled mug', 'is_enabled' => true]);
        CatalogProduct::factory()->create(['name' => 'Disabled poster', 'is_enabled' => false]);

        Livewire::actingAs($admin)->test(CatalogManager::class)
            ->assertSee('Enabled mug')->assertSee('Disabled poster')
            ->set('status', 'enabled')->assertSee('Enabled mug')->assertDontSee('Disabled poster')
            ->set('status', 'disabled')->assertSee('Disabled poster')->assertDontSee('Enabled mug');
    }
}
