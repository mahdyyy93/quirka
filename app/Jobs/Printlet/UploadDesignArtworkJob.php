<?php

namespace App\Jobs\Printlet;

use App\Contracts\PrintletClient;
use App\Models\Design;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\PrintletOperations;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Uploads the untouched original through an upload intent (createArtworkUploadIntent → PUT →
 * completeArtworkUploadIntent), then polls until Printlet has validated it.
 */
class UploadDesignArtworkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithPrintlet, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 8;

    public function __construct(public readonly int $designId) {}

    public function handle(PrintletClient $client, PrintletOperations $operations): void
    {
        // A deleted design may still have orders waiting for its artwork.
        $design = Design::withTrashed()->find($this->designId);

        if (! $design || in_array($design->artwork_status, ['processing', 'ready'], true)) {
            return;
        }

        try {
            $intent = $operations->run(
                $design,
                'createArtworkUploadIntent',
                ['design' => $design->id, 'mime' => $design->mime, 'path' => $design->original_path],
                fn (string $key) => $client->createArtworkUploadIntent($key, 'design-'.$design->id, $design->mime, basename($design->original_path)),
                fn ($intent) => $intent->id,
            );

            $design->update(['printlet_artwork_id' => $intent->artworkId, 'artwork_status' => 'awaiting_upload']);

            $this->put($design, $intent->uploadUrl, $intent->uploadHeaders, $intent->maximumBytes);

            $artwork = $operations->run(
                $design,
                'completeArtworkUploadIntent',
                ['intent' => $intent->id],
                fn (string $key) => $client->completeArtworkUploadIntent($key, $intent->id),
                fn ($artwork) => $artwork->id,
            );

            $design->applyArtwork($artwork);

            PollArtworkJob::dispatch($design->id)->delay(now()->addSeconds(5));
        } catch (PrintletException $e) {
            $this->handlePrintletFailure($e, fn (PrintletException $e) => $design->update([
                'artwork_status' => 'failed',
                'artwork_warnings' => [$e->getMessage()],
            ]));
        }
    }

    /**
     * @param  array<string, string>  $headers
     */
    protected function put(Design $design, string $url, array $headers, int $maximumBytes): void
    {
        $bytes = Storage::disk(Design::disk())->get($design->original_path);

        if ($bytes === null || strlen($bytes) > $maximumBytes) {
            throw new PrintletException('The original artwork is missing or exceeds the upload limit.', errorCode: 'artwork_unusable');
        }

        try {
            $response = Http::withHeaders($headers)->withBody($bytes, $design->mime)->timeout(120)->put($url);
        } catch (ConnectionException) {
            throw new PrintletException('Artwork upload failed to connect.', errorCode: 'upload_connection_failed', retryable: true);
        }

        if (! $response->successful()) {
            throw new PrintletException('Artwork upload was rejected.', $response->status(), 'upload_rejected', retryable: $response->serverError());
        }
    }
}
