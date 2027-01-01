<?php

namespace Tests\Feature;

use App\Models\Design;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesListings;
use Tests\TestCase;

class ShareMetaTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    public function test_a_design_page_previews_its_title_artist_and_image(): void
    {
        $artist = User::factory()->create(['role' => 'artist', 'name' => 'Sara Adel']);
        [$listing] = $this->makeLiveListing(artist: $artist);
        $design = $listing->design;

        $this->get(route('shop.design', $design))
            ->assertOk()
            ->assertSee('<meta property="og:title" content="'.e($design->title.' by Sara Adel').'">', false)
            ->assertSee('<meta property="og:image" content="'.e(url($design->imageUrl())).'">', false);
    }

    public function test_an_artist_page_previews_the_artist(): void
    {
        $artist = User::factory()->create(['role' => 'artist', 'name' => 'Sara Adel']);

        $this->get(route('shop.artist', $artist))
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Sara Adel on '.config('app.name').'">', false)
            ->assertSee('<meta property="og:type" content="profile">', false);
    }

    public function test_a_listing_page_previews_the_product_and_price(): void
    {
        [$listing] = $this->makeLiveListing([['A4', 100.0, 155.0]]);

        $this->get(route('shop.listing', $listing))
            ->assertOk()
            ->assertSee('property="og:title"', false)
            ->assertSee('From EGP 155.00', false)
            ->assertSee('<meta property="og:type" content="product">', false);
    }

    public function test_the_sell_page_has_its_own_preview(): void
    {
        $this->get(route('artists.join'))
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Sell your designs on Quirka">', false);
    }

    public function test_preview_values_are_escaped(): void
    {
        $artist = User::factory()->create(['role' => 'artist', 'name' => 'Sara']);
        [$listing] = $this->makeLiveListing(artist: $artist);
        Design::whereKey($listing->design_id)->update(['title' => '"><script>alert(1)</script>']);

        $this->get(route('shop.design', $listing->design->fresh()))
            ->assertOk()
            ->assertDontSee('"><script>alert(1)</script>', false);
    }

    public function test_other_pages_get_the_site_defaults_once(): void
    {
        $html = $this->get(route('legal.terms'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'property="og:title"'));
        $this->assertStringContainsString('<meta property="og:site_name" content="'.config('app.name').'">', $html);
    }
}
