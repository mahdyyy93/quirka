<?php

namespace App\Console\Commands;

use App\Contracts\PrintletClient;
use App\Jobs\Printlet\ProcessPrintletEventJob;
use App\Models\PrintletEvent;
use App\Models\PrintletSyncCursor;
use App\Services\Printlet\Events\PrintletEventRecorder;
use App\Services\Printlet\Exceptions\PrintletException;
use Illuminate\Console\Command;

class SyncPrintletEvents extends Command
{
    public const STREAM = 'events';

    protected $signature = 'printlet:sync-events {--reset-cursor : Forget the stored cursor and read the feed from the start}';

    protected $description = 'Reconcile missed Printlet events from GET /events (cursor kept in the database).';

    public function handle(PrintletClient $client, PrintletEventRecorder $recorder): int
    {
        if ($this->option('reset-cursor')) {
            PrintletSyncCursor::put(self::STREAM, null);
            $this->warn('Event cursor has been reset.');
        }

        $cursor = PrintletSyncCursor::get(self::STREAM);
        $processed = 0;

        try {
            do {
                $page = $client->listEvents($cursor, 100);

                // Catalog changes first, so later events never rely on a stale catalog.
                $events = collect($page->data)->sortBy(fn (array $event) => str_starts_with((string) ($event['type'] ?? ''), 'catalog') ? 0 : 1)->values();

                foreach ($events as $payload) {
                    $event = $recorder->record($payload, PrintletEvent::SOURCE_POLL)
                        ?? PrintletEvent::where('event_id', $payload['id'] ?? '')->whereNull('processed_at')->first();

                    if ($event) {
                        ProcessPrintletEventJob::dispatch($event->id);
                        $processed++;
                    }
                }

                // Persist only after the page is recorded, so a crash re-reads it instead of skipping it.
                if ($page->nextCursor !== null) {
                    $cursor = $page->nextCursor;
                    PrintletSyncCursor::put(self::STREAM, $cursor);
                }
            } while ($page->hasMore);
        } catch (PrintletException $e) {
            $this->error("Printlet events sync failed [{$e->errorCode}]: {$e->getMessage()}".($e->requestId ? " (request {$e->requestId})" : ''));

            return self::FAILURE;
        }

        $this->info("Recorded and queued {$processed} event(s).");

        return self::SUCCESS;
    }
}
