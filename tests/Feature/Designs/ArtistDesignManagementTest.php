<?php

namespace Tests\Feature\Designs;

use App\Enums\DesignStatus;
use App\Livewire\Admin\DesignModeration;
use App\Livewire\Admin\ListingCosts;
use App\Livewire\Artist\Designs\Index;
use App\Livewire\Artist\Designs\Manage;
use App\Models\CatalogVariant;
use App\Models\Design;
use App\Models\Listing;
use App\Models\ListingVariant;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Cart\CartHydrator;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\CreatesListings;
use Tests\TestCase;

class ArtistDesignManagementTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    private User $artist;

    private Listing $listing;

    private Design $design;

    /** @var array<int, ListingVariant> */
    private array $variants;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake(Design::previewDisk());

        $this->artist = User::factory()->artist()->create();
        [$this->listing, $this->variants] = $this->makeLiveListing([['A4', 100.0, 155.0], ['A3', 150.0, 220.0]], $this->artist);
        $this->design = $this->listing->design;
    }

    private function manage(?User $user = null): Testable
    {
        return Livewire::actingAs($user ?? $this->artist)->test(Manage::class, ['design' => $this->design]);
    }

    private function assertOnSale(bool $onSale): void
    {
        $status = $onSale ? 200 : 404;

        $this->assertSame($onSale, Design::onSale()->whereKey($this->design->id)->exists());
        $this->get(route('shop.design', $this->design))->assertStatus($status);
        $this->get(route('shop.listing', $this->listing))->assertStatus($status);
        $this->assertCount($onSale ? 1 : 0, app(CartHydrator::class)->hydrate([
            ['key' => 'a', 'listing_variant_id' => $this->variants[0]->id, 'quantity' => 1, 'phone_model' => null],
        ]));
    }

    public function test_artist_edits_title_and_description_without_changing_the_link_or_approval(): void
    {
        $slug = $this->design->slug;

        $this->manage()->set('title', 'New name')->set('description', 'About it')->call('saveDetails')->assertHasNoErrors();

        $design = $this->design->fresh();
        $this->assertSame(['New name', 'About it', $slug], [$design->title, $design->description, $design->slug]);
        $this->assertSame(DesignStatus::APPROVED, $design->status);
    }

    public function test_artist_sets_the_earnings_range_of_a_product_and_prices_follow(): void
    {
        $before = (float) $this->variants[0]->price;

        $this->manage()->call('editListing', $this->listing->id)
            ->set('editMinProfit', 150)->set('editMaxProfit', 180)
            ->call('saveListing')->assertHasNoErrors();

        $variant = $this->variants[0]->fresh();
        $this->assertSame(150.0, (float) $variant->artist_profit);
        $this->assertGreaterThan($before, (float) $variant->price);
    }

    public function test_earnings_outside_the_platform_limits_are_refused_and_nothing_is_saved(): void
    {
        $this->manage()->call('editListing', $this->listing->id)
            ->set('editVariants', [$this->variants[0]->catalog_variant_id])
            ->set('editMinProfit', 1)->set('editMaxProfit', 100000)
            ->call('saveListing')->assertHasErrors('profit');

        $this->assertTrue($this->variants[1]->fresh()->is_active);
    }

    public function test_artist_chooses_which_sizes_are_sold_and_adds_new_ones(): void
    {
        $new = CatalogVariant::factory()->create(['catalog_product_id' => $this->listing->catalog_product_id, 'label' => 'A2']);

        $this->manage()->call('editListing', $this->listing->id)
            ->set('editVariants', [$this->variants[0]->catalog_variant_id, $new->id])
            ->call('saveListing')->assertHasNoErrors();

        $this->assertTrue($this->variants[0]->fresh()->is_active);
        $this->assertFalse($this->variants[1]->fresh()->is_active);
        $this->assertDatabaseHas('listing_variants', ['listing_id' => $this->listing->id, 'catalog_variant_id' => $new->id, 'is_active' => true]);

        $this->manage()->call('editListing', $this->listing->id)
            ->set('editVariants', [])->call('saveListing')->assertHasErrors('variants');
    }

    public function test_a_new_placement_keeps_prices(): void
    {
        $area = $this->listing->printAreas->first();
        $area->technique->update(['placement_presets' => ['center', 'top']]);

        $this->manage()->call('editListing', $this->listing->id)
            ->set("editAreas.{$area->catalog_print_area_id}.placement_preset", 'top')
            ->call('saveListing')->assertHasNoErrors();

        $this->assertSame('top', $this->listing->printAreas()->first()->placement_preset);
        $this->assertNotNull($this->variants[0]->fresh()->price);
    }

    public function test_a_new_technique_clears_costs_until_an_admin_confirms_them(): void
    {
        $area = $this->listing->printAreas->first();
        $other = $area->technique->replicate();
        $other->printlet_id = 'another-technique';
        $other->save();

        $this->manage()->call('editListing', $this->listing->id)
            ->set("editAreas.{$area->catalog_print_area_id}.technique_id", $other->id)
            ->call('saveListing')->assertHasNoErrors();

        $variant = $this->variants[0]->fresh();
        $this->assertNull($variant->print_cost);
        $this->assertNull($variant->price);
        $this->assertOnSale(false);
    }

    public function test_products_are_locked_while_the_design_awaits_review(): void
    {
        $this->design->update(['status' => DesignStatus::SUBMITTED]);

        $this->manage()->call('editListing', $this->listing->id)->assertForbidden();
        $this->manage()->call('removeListing', $this->listing->id)->assertForbidden();
        $this->manage()->call('addListing')->assertForbidden();
        $this->assertModelExists($this->listing);
    }

    public function test_artist_removes_a_product_from_an_approved_design(): void
    {
        $this->manage()->call('removeListing', $this->listing->id);

        $this->assertModelMissing($this->listing);
    }

    public function test_deactivating_takes_a_design_off_sale_and_reactivating_restores_it(): void
    {
        $this->assertOnSale(true);

        $this->manage()->call('deactivate');
        $this->assertOnSale(false);
        $this->assertSame(DesignStatus::APPROVED, $this->design->fresh()->status);

        $this->manage()->call('reactivate');
        $this->assertOnSale(true);
    }

    public function test_admin_sees_that_the_artist_deactivated_a_design(): void
    {
        $admin = User::factory()->admin()->create();
        $this->design->update(['deactivated_at' => now()]);

        Livewire::actingAs($admin)->test(Index::class)->assertSee('(deactivated by artist)');

        $this->design->update(['status' => DesignStatus::SUBMITTED]);
        Livewire::actingAs($admin)->test(DesignModeration::class)->assertSee('(deactivated by artist)');

        $this->manage($admin)->call('reactivate')->assertForbidden();
    }

    public function test_deleting_a_design_soft_deletes_it_and_keeps_it_for_existing_orders(): void
    {
        $item = new OrderItem(['design_id' => $this->design->id]);

        $this->manage()->call('deleteDesign')->assertRedirect(route('designs.index'));

        $this->assertSoftDeleted($this->design);
        $this->assertModelExists($this->listing);
        $this->assertSame($this->design->id, $item->design?->id);
        $this->assertOnSale(false);
        Livewire::actingAs($this->artist)->test(Index::class)->assertDontSee($this->design->title);
        Livewire::actingAs(User::factory()->admin()->create())->test(ListingCosts::class)->assertDontSee($this->design->title);
        $this->actingAs($this->artist)->get(route('artist.designs.manage', $this->design))->assertNotFound();
    }

    public function test_an_artist_cannot_manage_another_artists_design(): void
    {
        $this->manage(User::factory()->artist()->create())->assertForbidden();
    }

    public function test_artist_is_told_the_minimum_artwork_size_of_a_print_area(): void
    {
        $this->listing->printAreas->first()->technique->update(['design_box' => ['width_cm' => 50, 'height_cm' => 70]]);
        $this->design->update(['width' => 1365, 'height' => 2048]);

        $this->manage()->call('editListing', $this->listing->id)
            ->assertSee('at least 2953 × 4134 px')
            ->assertSee('too small to print here');

        $this->design->update(['width' => 2953, 'height' => 4134]);

        $this->manage()->call('editListing', $this->listing->id)->assertDontSee('too small to print here');
    }
}
