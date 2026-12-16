<?php

namespace App\Services\Printlet\Events;

use App\Models\PrintletEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

class PrintletEventRecorder
{
    /**
     * Persist an Event (id, type, environment, occurred_at, resource). Returns null for an event
     * that has already been recorded, so replays and overlap between webhook and poller are harmless.
     *
     * @param  array<string, mixed>  $event
     */
    public function record(array $event, string $source): ?PrintletEvent
    {
        $id = $event['id'] ?? null;
        $type = $event['type'] ?? null;

        if (! is_string($id) || $id === '' || ! is_string($type) || $type === '') {
            return null;
        }

        try {
            return PrintletEvent::create([
                'event_id' => $id,
                'type' => $type,
                'environment' => $event['environment'] ?? null,
                'occurred_at' => isset($event['occurred_at']) ? Carbon::parse($event['occurred_at']) : null,
                'resource' => is_array($event['resource'] ?? null) ? $event['resource'] : null,
                'source' => $source,
            ]);
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }
}
