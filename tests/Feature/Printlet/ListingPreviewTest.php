<?php

namespace Tests\Feature\Printlet;

use App\Contracts\PrintletClient;
use App\Jobs\Printlet\GenerateListingPreviewJob;
use App\Jobs\Printlet\RefreshListingPreviewJob;
use App\Models\CatalogCountry;
use App\Models\ListingPreview;
use App\Services\Printlet\Data\Preview;
use App\Services\Printlet\PrintletConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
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
}
