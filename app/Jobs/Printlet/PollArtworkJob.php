<?php

namespace App\Jobs\Printlet;

use App\Contracts\PrintletClient;
use App\Models\Design;
use App\Services\Printlet\Exceptions\PrintletException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Artwork validation is asynchronous: poll getArtwork until a terminal status (ready, failed,
 * expired, deleted). Printlet's artwork lifecycle events also trigger the same refresh.
 */
class PollArtworkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithPrintlet, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 0;

    public function __construct(public readonly int $designId) {}

    public function retryUntil(): \DateTimeInterface
    {
        return now()->addHour();
    }

    public function handle(PrintletClient $client): void
    {
        // A deleted design may still have orders waiting for its artwork.
        $design = Design::withTrashed()->find($this->designId);

        if (! $design || ! $design->printlet_artwork_id) {
            return;
        }

        try {
            $artwork = $client->getArtwork($design->printlet_artwork_id);
        } catch (PrintletException $e) {
            $this->handlePrintletFailure($e, fn () => null);

            return;
        }

        $design->applyArtwork($artwork);

        if (! $artwork->isTerminal()) {
            $this->release(min(60, 5 * max(1, $this->attempts())));
        }
    }
}
