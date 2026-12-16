<?php

namespace App\Http\Controllers;

use App\Jobs\Printlet\ProcessPrintletEventJob;
use App\Models\PrintletEvent;
use App\Services\Printlet\Events\PrintletEventRecorder;
use App\Services\Printlet\Events\WebhookVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Receives Printlet webhook deliveries. Verification uses the raw body, the event is persisted before
 * any 2xx is returned, and processing is queued and idempotent. It fails closed in every environment.
 */
class WebhookController extends Controller
{
    public function handle(Request $request, WebhookVerifier $verifier, PrintletEventRecorder $recorder): JsonResponse
    {
        if (! $verifier->isConfigured()) {
            Log::error('Printlet webhook rejected: PRINTLET_WEBHOOK_SECRET is not configured');

            return response()->json(['error' => 'Webhook receiver is not configured'], 503);
        }

        if (! $verifier->verify($request)) {
            Log::warning('Printlet webhook signature/timestamp verification failed', ['ip' => $request->ip()]);

            return response()->json(['error' => 'Invalid or expired webhook signature'], 401);
        }

        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload) || ! isset($payload['id'], $payload['type'])) {
            return response()->json(['error' => 'Malformed event'], 400);
        }

        $event = $recorder->record($payload, PrintletEvent::SOURCE_WEBHOOK);

        if ($event === null) {
            return response()->json(['message' => 'Event already received']);
        }

        ProcessPrintletEventJob::dispatch($event->id);

        return response()->json(['message' => 'Event received']);
    }
}
