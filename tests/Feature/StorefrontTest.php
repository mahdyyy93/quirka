<?php

namespace Tests\Feature;

use App\Models\CatalogProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesListings;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    public function test_design_page_lists_every_live_product_for_the_design(): void
    {
        [$listing] = $this->makeLiveListing([['A4', 100, 155]], product: CatalogProduct::factory()->create(['name' => 'Framed poster']));
        $mug = CatalogProduct::factory()->create(['name' => 'Ceramic mug']);
        [$mugListing] = $this->makeLiveListing([['11oz', 40, 90]], $listing->design->user, ['design_id' => $listing->design_id], $mug);

        $this->get(route('shop.design', $listing->design))
            ->assertOk()
            ->assertSee('Framed poster')
            ->assertSee('Ceramic mug');

        $this->assertSame($listing->design_id, $mugListing->design_id);
    }

    public function test_listing_page_renders_variants_and_price(): void
    {
        [$listing] = $this->makeLiveListing([['A4', 100, 155], ['A3', 200, 300]]);

        $this->get(route('shop.listing', $listing))
            ->assertOk()
            ->assertSee('A4')
            ->assertSee('A3');
    }

    public function test_listing_of_an_unapproved_design_is_hidden(): void
    {
        [$listing] = $this->makeLiveListing();
        $listing->design->update(['status' => 'submitted']);

        $this->get(route('shop.listing', $listing))->assertNotFound();
        $this->get(route('shop.design', $listing->design))->assertNotFound();
    }

    public function test_disabled_catalog_product_hides_the_listing(): void
    {
        [$listing] = $this->makeLiveListing();
        $listing->catalogProduct->update(['is_enabled' => false]);

        $this->get(route('shop.listing', $listing))->assertNotFound();
    }

    public function test_shop_index_shows_designs_with_starting_price_and_filters_by_product(): void
    {
        [$poster] = $this->makeLiveListing([['A4', 100, 155], ['A3', 200, 300]], product: CatalogProduct::factory()->create(['name' => 'Framed poster']));
        [$mug] = $this->makeLiveListing([['11oz', 40, 90]], product: CatalogProduct::factory()->create(['name' => 'Ceramic mug']));

        $this->get(route('shop.index'))
            ->assertOk()
            ->assertSee($poster->design->title)
            ->assertSee($mug->design->title)
            ->assertSee('from EGP 155.00');

        $filtered = $this->get(route('shop.index', ['product' => $mug->catalog_product_id]))->assertOk()->viewData('designs');

        $this->assertSame([$mug->design_id], $filtered->pluck('id')->all());
    }

    public function test_search_finds_designs_by_title_artist_and_product_and_hides_the_rest(): void
    {
        [$cat] = $this->makeLiveListing(product: CatalogProduct::factory()->create(['name' => 'Ceramic mug']));
        [$tree] = $this->makeLiveListing(product: CatalogProduct::factory()->create(['name' => 'Framed poster']));
        $cat->design->update(['title' => 'Midnight Cat', 'description' => null]);
        $tree->design->update(['title' => 'Palm Tree', 'description' => null]);
        $cat->design->user->update(['name' => 'Salma Youssef']);
        $tree->design->user->update(['name' => 'Omar Fathy']);

        foreach (['midnight', 'salma', 'mug'] as $term) {
            $designs = $this->get(route('shop.index', ['q' => $term]))->assertOk()->viewData('designs');

            $this->assertSame([$cat->design_id], $designs->pluck('id')->all(), $term);
        }

        $this->get(route('shop.index', ['q' => 'midnight', 'product' => $tree->catalog_product_id]))
            ->assertOk()
            ->assertSee('Nothing matches yet');
        $this->get('/?q[]=broken')->assertOk();
    }

    public function test_listing_page_offers_each_colour_and_size_once(): void
    {
        [$listing, $variants] = $this->makeLiveListing([['Black / M', 100, 155], ['Black / L', 100, 160], ['White / M', 100, 155]]);
        foreach ([['Black', 'M'], ['Black', 'L'], ['White', 'M']] as $i => [$color, $size]) {
            $variants[$i]->catalogVariant->update(['options' => [
                ['name' => 'Color', 'value' => $color, 'color_hex' => '#123456'],
                ['name' => 'Size', 'value' => $size, 'color_hex' => null],
            ]]);
        }

        $content = $this->get(route('shop.listing', $listing))->assertOk()->getContent();

        $this->assertSame(2, substr_count($content, 'pickColor('));
        $this->assertSame(2, substr_count($content, 'pickSize('));
        $this->assertStringContainsString('name="listing_variant_id" value="'.$variants[0]->id.'"', $content);
    }

    public function test_shop_pagination_keeps_the_product_filter_and_returns_to_the_design_grid(): void
    {
        $product = CatalogProduct::factory()->create();
        foreach (range(1, 13) as $ignored) {
            $this->makeLiveListing(product: $product);
        }

        $designs = $this->get(route('shop.index', ['product' => $product->id]))->assertOk()->viewData('designs');

        $this->assertStringContainsString('product='.$product->id, $designs->nextPageUrl());
        $this->assertStringEndsWith('#collection-grid', $designs->nextPageUrl());
    }

    public function test_shop_index_shows_the_first_featured_design_in_the_hero_whatever_the_filter(): void
    {
        [$other] = $this->makeLiveListing();
        [$featured] = $this->makeLiveListing();
        [$newest] = $this->makeLiveListing();
        $featured->design->update(['is_featured' => true, 'featured_order' => 1]);
        $newest->design->update(['is_featured' => true, 'featured_order' => 2]);

        $this->get(route('shop.index', ['product' => $other->catalog_product_id]))
            ->assertOk()
            ->assertViewHas('heroDesign', fn ($design) => $design->is($featured->design))
            ->assertSee('data-test="hero-design"', false);
    }

    public function test_shop_index_renders_without_a_hero_design_when_nothing_is_on_sale(): void
    {
        $this->get(route('shop.index'))
            ->assertOk()
            ->assertDontSee('data-test="hero-design"', false)
            ->assertSee('No Designs Currently Available');
    }

    public function test_top_bar_offers_sign_in_to_guests_and_orders_to_customers(): void
    {
        $this->get(route('shop.index'))
            ->assertOk()
            ->assertSee(route('login'))
            ->assertDontSee(route('my-orders.index'));

        $this->actingAs(User::factory()->create())
            ->get(route('shop.index'))
            ->assertOk()
            ->assertSee(route('my-orders.index'))
            ->assertDontSee(route('login'));
    }

    public function test_artist_byline_shows_on_shop_design_and_listing_pages(): void
    {
        [$listing] = $this->makeLiveListing();
        $artist = $listing->design->user;
        $byline = 'by <a href="'.route('shop.artist', $artist).'"';

        $this->get(route('shop.index'))->assertOk()->assertSee($byline, false);
        $this->get(route('shop.design', $listing->design))->assertOk()->assertSee($byline, false);
        $this->get(route('shop.listing', $listing))->assertOk()->assertSee($byline, false);
    }

    public function test_artist_page_shows_their_on_sale_gallery_only(): void
    {
        [$listing] = $this->makeLiveListing();
        $artist = $listing->design->user;
        $artist->assignSingleRole('artist');
        [$other] = $this->makeLiveListing();
        $other->design->update(['title' => 'Someone Elses Work']);

        $this->get(route('shop.artist', $artist))
            ->assertOk()
            ->assertSee($artist->name)
            ->assertSee($listing->design->title)
            ->assertDontSee('Someone Elses Work');
    }

    public function test_product_shortcuts_show_on_the_shop_but_not_on_artist_pages(): void
    {
        [$listing] = $this->makeLiveListing();
        $artist = $listing->design->user;
        $artist->assignSingleRole('artist');

        $this->get(route('shop.index'))->assertOk()->assertSee('aria-label="Shop by product"', false);
        $this->get(route('shop.artist', $artist))->assertOk()->assertDontSee('aria-label="Shop by product"', false);
    }

    public function test_artist_page_is_not_found_for_non_artists(): void
    {
        $customer = User::factory()->customer()->create();

        $this->get(route('shop.artist', $customer))->assertNotFound();
    }
}
