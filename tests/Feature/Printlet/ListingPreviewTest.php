<?php

namespace Tests\Feature\Printlet;

use App\Contracts\PrintletClient;
use App\Jobs\Printlet\GenerateListingPreviewJob;
use App\Jobs\Printlet\RefreshListingPreviewJob;
use App\Livewire\Artist\Designs\Manage;
use App\Models\CatalogCountry;
use App\Models\Listing;
use App\Models\ListingPreview;
use App\Services\Cart\CartHydrator;
use App\Services\Listings\ListingPreviews;
use App\Services\Printlet\Data\Preview;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\PrintletConfig;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\CreatesListings;
use Tests\Support\RecordingPrintletClient;
use Tests\TestCase;

class ListingPreviewTest extends TestCase
{
    use CreatesListings;
    use RefreshDatabase;

    private RecordingPrintletClient $printlet;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        Storage::fake(ListingPreview::disk());
        $this->printlet = new RecordingPrintletClient;
        $this->app->instance(PrintletClient::class, $this->printlet);
        $this->app->instance(PrintletConfig::class, new PrintletConfig('https://x.test', 'prnt_test_k'));
        CatalogCountry::create(['printlet_id' => 'country-eg', 'revision' => 1, 'code' => 'EG', 'name' => 'Egypt', 'currency' => 'EGP']);
    }

    public function test_preview_is_requested_with_catalog_placement_only_polled_and_mockups_stored_locally(): void
    {
        Http::fake(['mock.test/*' => Http::response('IMG', 200, ['Content-Type' => 'image/png'])]);
        [$listing, [$variant]] = $this->makeLiveListing();
        $listing->design->update(['printlet_artwork_id' => 'art_9', 'artwork_revision' => 3, 'artwork_status' => 'ready']);

        $polls = 0;
        $this->printlet
            ->on('createPreview', fn () => new Preview('prev_1', 'queued', 'test'))
            ->on('getPreview', function () use (&$polls) {
                return ++$polls < 2
                    ? new Preview('prev_1', 'processing', 'test')
                    : new Preview('prev_1', 'ready', 'test', [['url' => 'https://mock.test/a.png', 'expires_at' => 'soon']]);
            });

        GenerateListingPreviewJob::dispatchSync($variant->id);
        foreach ([1, 2, 3] as $_) {
            RefreshListingPreviewJob::dispatchSync(ListingPreview::firstOrFail()->id);
        }

        [, $country, $configuration, $wait] = $this->printlet->callsTo('createPreview')[0];
        $this->assertSame('country-eg', $country);
        $this->assertSame(15, $wait);
        $area = $configuration['print_areas'][0];
        $this->assertSame('center', $area['placement_preset']);
        $this->assertSame(['id' => 'art_9', 'revision' => 3], $area['artwork']);
        $this->assertArrayNotHasKey('coordinates', $area);
        $this->assertArrayNotHasKey('quantity', $configuration);

        $preview = ListingPreview::firstOrFail()->fresh();
        $this->assertSame('ready', $preview->status);
        $this->assertTrue($preview->isReady());
        Storage::disk(ListingPreview::disk())->assertExists($preview->mockup_paths[0]);

        $this->get(route('shop.listing', $listing))->assertOk()->assertSee(str_replace('/', '\\/', $preview->mockupUrls()[0]), false);
    }

    public function test_no_preview_is_requested_until_the_artwork_is_ready(): void
    {
        [, [$variant]] = $this->makeLiveListing();

        GenerateListingPreviewJob::dispatchSync($variant->id);

        $this->assertSame([], $this->printlet->calls);
        $this->assertSame(0, ListingPreview::count());
    }

    public function test_one_mockup_is_requested_per_colour_and_shared_by_its_sizes(): void
    {
        Queue::fake();
        [$listing, $variants] = $this->makeLiveListing([['Black / A4', 100.0, 155.0], ['Black / A3', 120.0, 180.0], ['White / A4', 100.0, 155.0]]);
        foreach (['Black', 'Black', 'White'] as $i => $color) {
            $variants[$i]->catalogVariant->update(['options' => [['name' => 'Color', 'value' => $color]]]);
        }
        $listing->design->update(['artwork_status' => 'ready']);
        $previews = app(ListingPreviews::class);

        $previews->request($listing);
        $previews->request($listing);

        Queue::assertPushed(GenerateListingPreviewJob::class, 2);

        ListingPreview::where('listing_variant_id', $variants[0]->id)->update(['status' => 'ready', 'mockup_paths' => json_encode(['listing-previews/black.png'])]);
        ListingPreview::where('listing_variant_id', $variants[2]->id)->update(['status' => 'failed']);

        $urls = $previews->urlsByVariant($listing);
        $this->assertSame($urls[$variants[0]->id], $urls[$variants[1]->id]);
        $this->assertArrayNotHasKey($variants[2]->id, $urls);

        Livewire::actingAs($listing->design->user)->test(Manage::class, ['design' => $listing->design])
            ->assertSee($urls[$variants[0]->id])
            ->assertSee('Mockup failed')
            ->call('refreshPreviews', $listing->id);

        Queue::assertPushed(GenerateListingPreviewJob::class, 3);
    }

    public function test_a_resolution_refusal_takes_the_product_off_sale_until_printlet_accepts_it(): void
    {
        [$listing, [$variant]] = $this->makeLiveListing();
        $listing->design->update(['artwork_status' => 'ready', 'printlet_artwork_id' => 'art_1', 'artwork_revision' => 1]);
        $message = 'Artwork effective DPI is 69; minimum is 150.';

        $this->printlet->on('createPreview', fn () => throw new PrintletException($message, 422, 'artwork_dpi_too_low'));
        GenerateListingPreviewJob::dispatchSync($variant->id);

        $this->assertFalse(Listing::live()->whereKey($listing->id)->exists());
        $this->get(route('shop.listing', $listing))->assertNotFound();
        $this->get(route('shop.design', $listing->design))->assertNotFound();
        $this->assertCount(0, app(CartHydrator::class)->hydrate([['key' => 'a', 'listing_variant_id' => $variant->id, 'quantity' => 1, 'phone_model' => null]]));
        Livewire::actingAs($listing->design->user)->test(Manage::class, ['design' => $listing->design])
            ->assertSee('Not on sale: '.$message);

        $this->printlet
            ->on('createPreview', fn () => new Preview('prev_2', 'queued', 'test'))
            ->on('getPreview', fn () => new Preview('prev_2', 'failed', 'test'));
        GenerateListingPreviewJob::dispatchSync($variant->id);

        $this->assertNull($listing->fresh()->print_check_error);
        $this->get(route('shop.listing', $listing))->assertOk();
    }
}
