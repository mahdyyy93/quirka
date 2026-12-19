<?php

namespace App\Jobs\Printlet;

use App\Contracts\PrintletClient;
use App\Models\ListingPreview;
use App\Services\Printlet\Exceptions\PrintletException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Polls getPreview until terminal and, when ready, copies the (expiring) mockups to local storage.
 */
class RefreshListingPreviewJob implements ShouldQueue
{
    use Dispatchable, InteractsWithPrintlet, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 0;

    public function __construct(public readonly int $previewId) {}

    public function retryUntil(): \DateTimeInterface
    {
        return now()->addMinutes(30);
    }

    public function handle(PrintletClient $client): void
    {
        $preview = ListingPreview::find($this->previewId);

        if (! $preview || ! $preview->printlet_preview_id || $preview->status === 'ready') {
            return;
        }

        try {
            $remote = $client->getPreview($preview->printlet_preview_id);

            if (! $remote->isTerminal()) {
                $preview->update(['status' => $remote->status]);
                $this->release(min(30, 3 * max(1, $this->attempts())));

                return;
            }

            if (! $remote->isReady()) {
                $preview->update(['status' => $remote->status, 'error' => implode('; ', $remote->warnings) ?: null]);

                return;
            }

            $paths = $this->download($preview, $remote->mockups);
            $preview->update(['status' => 'ready', 'mockup_paths' => $paths, 'error' => null]);
        } catch (PrintletException $e) {
            $this->handlePrintletFailure($e, fn (PrintletException $e) => $preview->update(['status' => 'failed', 'error' => $e->getMessage()]));
        }
    }

    /**
     * @param  array<int, array{url: string, expires_at: string}>  $mockups
     * @return list<string>
     */
    protected function download(ListingPreview $preview, array $mockups): array
    {
        $paths = [];

        foreach ($mockups as $index => $mockup) {
            try {
                $response = Http::timeout(30)->get($mockup['url']);
            } catch (ConnectionException) {
                throw new PrintletException('Mockup download failed to connect.', errorCode: 'mockup_download_failed', retryable: true);
            }

            if (! $response->successful()) {
                throw new PrintletException('Mockup download was rejected.', $response->status(), 'mockup_download_failed', retryable: $response->status() !== 403 && $response->status() !== 404);
            }

            $extension = match (true) {
                str_contains((string) $response->header('Content-Type'), 'png') => 'png',
                str_contains((string) $response->header('Content-Type'), 'webp') => 'webp',
                default => 'jpg',
            };

            $path = "listing-previews/{$preview->id}-{$index}.{$extension}";
            Storage::disk(ListingPreview::disk())->put($path, $response->body());
            $paths[] = $path;
        }

        return $paths;
    }
}
