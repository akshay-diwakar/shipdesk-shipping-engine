<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessRazorpayWebhook implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     *
     * @var array<int, int>
     */
    public array $backoff = [10, 60, 300];

    /**
     * Create a new job instance.
     */
    public function __construct(public WebhookEvent $webhookEvent)
    {
        if (config('queue.default') !== 'sync') {
            $this->onConnection('redis');
        }
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $payload = $this->webhookEvent->payload ?? [];
        $eventId = $this->webhookEvent->event_id;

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

                        // Additional append-only wallet ledger deduplication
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

        $this->webhookEvent->update(['processed_at' => now()]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(?Throwable $exception): void
    {
        Log::error('Razorpay webhook processing failed.', [
            'event_id' => $this->webhookEvent->event_id,
            'exception' => $exception?->getMessage(),
        ]);
    }
}
