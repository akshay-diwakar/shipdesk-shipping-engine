<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessRazorpayWebhook;
use App\Models\WebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RazorpayWebhookController extends Controller
{
    /**
     * Handle incoming Razorpay webhook events with signature verification and idempotency.
     * Design decision: Webhooks return 200 immediately after signature verification & deduplication, offloading processing to Redis queue.
     */
    public function handle(Request $request): JsonResponse
    {
        $signature = (string) $request->header('X-Razorpay-Signature');
        $rawPayload = $request->getContent();
        $webhookSecret = (string) (config('services.razorpay.webhook_secret') ?? env('RAZORPAY_WEBHOOK_SECRET', ''));

        // 1. Verify webhook signature if secret is configured
        if (! empty($webhookSecret)) {
            $expectedSignature = hash_hmac('sha256', $rawPayload, $webhookSecret);

            if (! hash_equals($expectedSignature, $signature)) {
                return response()->json([
                    'message' => 'Invalid webhook signature.',
                    'errors' => ['signature' => ['Invalid webhook signature.']],
                ], 400);
            }
        }

        $payload = json_decode($rawPayload, true) ?? [];
        $eventId = (string) ($payload['event_id'] ?? $payload['id'] ?? ('evt_' . md5($rawPayload)));

        // 2. Idempotency Check: if this event was already processed, return 200 OK immediately
        if (WebhookEvent::where('event_id', $eventId)->exists()) {
            return response()->json([
                'status' => 'already_processed',
                'message' => 'Webhook event already processed.',
                'errors' => (object) [],
            ], 200);
        }

        // 3. Persist the event record
        $webhookEvent = WebhookEvent::create([
            'event_id' => $eventId,
            'payload' => $payload,
            'processed_at' => null,
        ]);

        // 4. Queue the webhook event for asynchronous processing on Redis queue
        ProcessRazorpayWebhook::dispatch($webhookEvent);

        return response()->json([
            'status' => 'success',
            'message' => 'Webhook event received and queued.',
            'errors' => (object) [],
        ], 200);
    }
}
