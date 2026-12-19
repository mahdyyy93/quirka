<?php

namespace Tests\Feature\Printlet;

use App\Contracts\PrintletClient;
use App\Jobs\Printlet\PollArtworkJob;
use App\Jobs\Printlet\UploadDesignArtworkJob;
use App\Models\Design;
use App\Models\PrintletOperation;
use App\Models\User;
use App\Services\Designs\DesignService;
use App\Services\Printlet\Data\Artwork;
use App\Services\Printlet\Data\ArtworkUploadIntent;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\PrintletConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakePrintletClient;
use Tests\TestCase;

class ArtworkPipelineTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    public array $calls = [];

    /** @var list<string> */
    public array $intentKeys = [];

    public int $pollsUntilReady = 2;

    public ?Artwork $terminal = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Design::disk());
        Http::fake(['upload.test/*' => Http::response('', 200)]);

        $test = $this;
        $this->app->instance(PrintletClient::class, new class($test) extends FakePrintletClient
        {
            public function __construct(private ArtworkPipelineTest $test) {}

            public function createArtworkUploadIntent(string $idempotencyKey, string $merchantArtworkId, string $mimeType, ?string $fileName = null): ArtworkUploadIntent
            {
                $this->test->calls[] = 'intent';
                $this->test->intentKeys[] = $idempotencyKey;

                return new ArtworkUploadIntent('intent_1', 'art_1', 'https://upload.test/put', ['x-amz-meta' => 'a'], 1_000_000, 'later');
            }

            public function completeArtworkUploadIntent(string $idempotencyKey, string $uploadIntentId): Artwork
            {
                $this->test->calls[] = 'complete';

                return new Artwork('art_1', 1, 'processing', 'test');
            }

            public function getArtwork(string $artworkId): Artwork
            {
                $this->test->calls[] = 'get';

                if ($this->test->terminal) {
                    return $this->test->terminal;
                }

                return new Artwork('art_1', 2, --$this->test->pollsUntilReady > 0 ? 'processing' : 'ready', 'test', 3000, 4000);
            }
        });
    }

    private function design(): Design
    {
        $design = Design::factory()->submitted()->create(['original_path' => 'designs/a.png']);
        Storage::disk(Design::disk())->put('designs/a.png', 'PNGBYTES');

        return $design;
    }

    public function test_upload_job_runs_intent_put_complete_in_order_with_the_untouched_bytes(): void
    {
        Queue::fake([PollArtworkJob::class]);
        $design = $this->design();

        UploadDesignArtworkJob::dispatchSync($design->id);

        $this->assertSame(['intent', 'complete'], $this->calls);
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r->url() === 'https://upload.test/put' && $r->body() === 'PNGBYTES' && $r->header('x-amz-meta')[0] === 'a');

        $design->refresh();
        $this->assertSame('art_1', $design->printlet_artwork_id);
        $this->assertSame('processing', $design->artwork_status);
        Queue::assertPushed(PollArtworkJob::class);
        $this->assertSame(2, PrintletOperation::where('status', 'succeeded')->count());
    }

    public function test_polling_reaches_ready_and_gates_fulfillment_when_required(): void
    {
        config(['services.printlet.require_ready_artwork' => true]);
        $design = $this->design();
        $design->update(['printlet_artwork_id' => 'art_1', 'artwork_status' => 'processing']);

        $this->assertFalse($design->fresh()->isFulfillable());

        PollArtworkJob::dispatchSync($design->id);
        $this->assertSame('processing', $design->fresh()->artwork_status);

        PollArtworkJob::dispatchSync($design->id);
        $design->refresh();
        $this->assertSame('ready', $design->artwork_status);
        $this->assertSame(2, $design->artwork_revision);
        $this->assertTrue($design->isFulfillable());
    }

    public function test_rejected_artwork_is_recorded_with_its_warnings_and_not_fulfillable(): void
    {
        config(['services.printlet.require_ready_artwork' => true]);
        $this->terminal = new Artwork('art_1', 1, 'failed', 'test', null, null, ['Resolution too low']);
        $design = $this->design();
        $design->update(['printlet_artwork_id' => 'art_1', 'artwork_status' => 'processing']);

        PollArtworkJob::dispatchSync($design->id);

        $design->refresh();
        $this->assertSame('failed', $design->artwork_status);
        $this->assertSame(['Resolution too low'], $design->artwork_warnings);
        $this->assertFalse($design->isFulfillable());
    }

    public function test_oversized_original_fails_permanently_without_calling_put(): void
    {
        $design = $this->design();
        Storage::disk(Design::disk())->put('designs/a.png', str_repeat('x', 1_000_001));

        UploadDesignArtworkJob::dispatchSync($design->id);

        $this->assertSame('failed', $design->fresh()->artwork_status);
        Http::assertNothingSent();
    }

    public function test_submitting_a_design_dispatches_the_upload_only_when_the_integration_is_configured(): void
    {
        Queue::fake();
        $artist = User::factory()->artist()->create();
        $design = Design::factory()->draft()->create(['user_id' => $artist->id]);

        app(DesignService::class)->submit($design, $artist);
        Queue::assertNothingPushed();

        $design2 = Design::factory()->draft()->create(['user_id' => $artist->id]);
        $this->app->instance(PrintletConfig::class, new PrintletConfig('https://x.test', 'prnt_test_k'));

        app(DesignService::class)->submit($design2, $artist);
        Queue::assertPushed(UploadDesignArtworkJob::class, fn ($job) => $job->designId === $design2->id);
    }

    public function test_exception_class_is_available_for_retry_handling(): void
    {
        $this->assertTrue(class_exists(PrintletException::class));
    }
}
