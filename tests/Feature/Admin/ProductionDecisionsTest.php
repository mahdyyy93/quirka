<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\CatalogManager;
use App\Models\CatalogTechnique;
use App\Models\CatalogVariant;
use App\Models\User;
use App\Support\BackOfficeMenu;
use App\Support\ProductionDecisions;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\CreatesListings;
use Tests\TestCase;

class ProductionDecisionsTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->admin = User::factory()->admin()->create();
    }

    /**
     * @return array<string, bool> decision_pending by menu label
     */
    private function sidebarMarks(User $user): array
    {
        $marks = [];
        foreach (BackOfficeMenu::for($user) as $group) {
            foreach ($group['items'] as $item) {
                $marks[$item['label']] = $item['decision_pending'];
            }
        }

        return $marks;
    }

    public function test_the_catalog_link_is_marked_until_every_product_designs_use_is_costed(): void
    {
        [$listing, [$variant]] = $this->makeLiveListing();
        $size = $variant->catalogVariant;
        $technique = $listing->printAreas()->sole()->technique;

        $this->assertTrue($this->sidebarMarks($this->admin)['Catalog']);
        $this->assertSame([$listing->catalog_product_id => 2], ProductionDecisions::catalogProductsMissingCosts()->all());

        $size->update(['print_cost' => 80]);
        $this->assertTrue($this->sidebarMarks($this->admin)['Catalog']);

        $technique->update(['printlet_price' => 0, 'manual_price' => 0]);
        $this->assertFalse($this->sidebarMarks($this->admin)['Catalog']);

        CatalogVariant::factory()->create(['catalog_product_id' => $listing->catalog_product_id]);
        $this->assertTrue($this->sidebarMarks($this->admin)['Catalog']);
    }

    public function test_products_no_design_uses_do_not_mark_the_catalog(): void
    {
        CatalogTechnique::factory()->create();
        CatalogVariant::factory()->create();

        $this->assertSame([], ProductionDecisions::pendingRoutes());
        $this->assertFalse($this->sidebarMarks($this->admin)['Catalog']);
    }

    public function test_settings_pages_count_their_defaults_as_recorded_but_still_mark_every_input(): void
    {
        $marks = $this->sidebarMarks($this->admin);
        $this->assertFalse($marks['Pricing limits']);
        $this->assertFalse($marks['Fulfillment']);

        $pricing = $this->actingAs($this->admin)->get(route('pricing-limits.index'))->assertOk();
        $this->assertSame(6, substr_count($pricing->getContent(), 'title="Production decision"'));

        $fulfillment = $this->actingAs($this->admin)->get(route('fulfillment-settings.index'))->assertOk();
        $this->assertSame(2, substr_count($fulfillment->getContent(), 'title="Production decision"'));
    }

    public function test_cost_inputs_stay_marked_after_they_are_filled(): void
    {
        [$listing, [$variant]] = $this->makeLiveListing();
        $variant->catalogVariant->update(['print_cost' => 80]);
        $listing->printAreas()->sole()->technique->update(['printlet_price' => 0, 'manual_price' => 0]);

        Livewire::actingAs($this->admin)->test(CatalogManager::class)
            ->call('selectProduct', $listing->catalog_product_id)
            ->assertSee('Base cost for', false)
            ->assertSeeHtml('title="Production decision"');

        $this->actingAs($this->admin)->get(route('catalog.index'))->assertDontSee('Production decisions missing');
    }

    public function test_the_sidebar_mark_is_shown_on_the_page_and_never_to_artists(): void
    {
        $this->makeLiveListing();

        $this->actingAs($this->admin)->get(route('catalog.index'))->assertSee('Production decisions missing');

        $this->assertNotContains(true, $this->sidebarMarks(User::factory()->artist()->create()));
    }
}
