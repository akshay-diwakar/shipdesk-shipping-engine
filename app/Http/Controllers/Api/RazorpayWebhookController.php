<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RazorpayWebhookController extends Controller
{
    /**
     * Handle incoming Razorpay webhook events with signature verification and idempotency.
     * Design decision: Webhook events are deduplicated via webhook_events table, ensuring retries never double credit.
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
            ], 200);
        }

        // 3. Persist the event record
        $webhookEvent = WebhookEvent::create([
            'event_id' => $eventId,
            'payload' => $payload,
            'processed_at' => null,
        ]);

        // 4. Process payment event (payment.captured or order.paid)
        $event = (string) ($payload['event'] ?? '');

        if (in_array($event, ['payment.captured', 'order.paid'])) {
            $payment = $payload['payload']['payment']['entity'] ?? [];
            $amountInPaise = (float) ($payment['amount'] ?? 0);
            $amountInRupees = round($amountInPaise / 100, 2);
            $paymentId = (string) ($payment['id'] ?? $eventId);
            $sellerId = $payment['notes']['seller_id'] ?? null;

            if ($sellerId && $amountInRupees > 0) {
                $seller = User::find($sellerId);

                if ($seller) {
                    DB::transaction(function () use ($seller, $amountInRupees, $paymentId) {
                        $wallet = $seller->wallet()->lockForUpdate()->first()
                            ?? $seller->wallet()->create(['balance' => 0.00]);

                        // Additional ledger-level deduplication
                        if (! $wallet->transactions()->where('reference', $paymentId)->exists()) {
                            $newBalance = round((float) $wallet->balance + $amountInRupees, 2);
                            $wallet->update(['balance' => $newBalance]);

                            $wallet->transactions()->create([
                                'type' => 'credit',
                                'amount' => $amountInRupees,
                                'reference' => $paymentId,
                                'balance_after' => $newBalance,
                            ]);
                        }
                    });
                }
            }
        }

        $webhookEvent->update(['processed_at' => now()]);

        return response()->json([
            'status' => 'success',
            'message' => 'Webhook event processed successfully.',
        ], 200);
    }
}
