<?php

namespace App\Jobs\Printlet;

use App\Contracts\PrintletClient;
use App\Models\Design;
use App\Models\ListingPreview;
use App\Models\Order;
use App\Models\PrintletEvent;
use App\Services\Printlet\Exceptions\PrintletException;
use App\Services\Printlet\Orders\PrintletOrderStatusMapper;
use App\Services\Printlet\PrintletConfig;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Acts on one persisted event. The event payload only says which resource changed; the current
 * state is refetched with a GET, so out-of-order or replayed events cannot move data backwards.
 */
class ProcessPrintletEventJob implements ShouldQueue
{
    use Dispatchable, InteractsWithPrintlet, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 8;

    public function __construct(public readonly int $eventRowId) {}

    public function handle(PrintletClient $client, PrintletOrderStatusMapper $mapper, PrintletConfig $config): void
    {
        $event = PrintletEvent::find($this->eventRowId);

        if (! $event || $event->processed_at !== null) {
            return;
        }

        $event->increment('attempts');

        if ($event->environment !== null && $event->environment !== $config->environment()) {
            $event->update(['processed_at' => now(), 'error' => 'Ignored: event belongs to a different environment.']);

            return;
        }

        try {
            $note = match ($event->kind()) {
                'order' => $this->refreshOrder($event, $client, $mapper),
                'artwork' => $this->refreshArtwork($event, $client),
                'preview' => $this->refreshPreview($event),
                'catalog' => $this->refreshCatalog(),
                'installation' => 'Ignored: installation event (e.g. test.ping).',
                default => 'Ignored: unrecognised event type.',
            };

            $event->update(['processed_at' => now(), 'error' => $note]);
        } catch (PrintletException $e) {
            $this->handlePrintletFailure($e, fn (PrintletException $e) => $event->update(['error' => '['.($e->errorCode ?? 'error').'] '.$e->getMessage()]));
        }
    }

    protected function refreshOrder(PrintletEvent $event, PrintletClient $client, PrintletOrderStatusMapper $mapper): ?string
    {
        $order = $event->resourceId() ? Order::where('printlet_order_id', $event->resourceId())->first() : null;

        if (! $order) {
            return 'Ignored: no local order for this Printlet order.';
        }

        $mapper->apply($order, $client->getOrder($order->printlet_order_id));

        return null;
    }

    protected function refreshArtwork(PrintletEvent $event, PrintletClient $client): ?string
    {
        $design = $event->resourceId() ? Design::where('printlet_artwork_id', $event->resourceId())->first() : null;

        if (! $design) {
            return 'Ignored: no local design for this artwork.';
        }

        $design->applyArtwork($client->getArtwork($design->printlet_artwork_id));

        return null;
    }

    protected function refreshPreview(PrintletEvent $event): ?string
    {
        $preview = $event->resourceId() ? ListingPreview::where('printlet_preview_id', $event->resourceId())->first() : null;

        if (! $preview) {
            return 'Ignored: no local preview for this Printlet preview.';
        }

        RefreshListingPreviewJob::dispatch($preview->id);

        return null;
    }

    /**
     * Catalog changes are applied before anything relies on the changed entities.
     */
    protected function refreshCatalog(): ?string
    {
        SyncCatalogChangesJob::dispatchSync();

        return null;
    }
}
