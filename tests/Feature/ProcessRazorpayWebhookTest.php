<?php

use App\Jobs\ProcessRazorpayWebhook;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

test('process razorpay webhook job successfully credits seller wallet and updates processed_at', function () {
    $seller = User::factory()->seller()->create();
    $seller->wallet->update(['balance' => 100.00]);

    $eventId = 'evt_test_' . uniqid();
    $paymentId = 'pay_test_' . uniqid();

    $webhookEvent = WebhookEvent::create([
        'event_id' => $eventId,
        'payload' => [
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => $paymentId,
                        'amount' => 50000, // 500.00 INR
                        'notes' => [
                            'seller_id' => (string) $seller->id,
                        ],
                    ],
                ],
            ],
        ],
        'processed_at' => null,
    ]);

    $job = new ProcessRazorpayWebhook($webhookEvent);
    $job->handle();

    // Verify wallet was credited
    expect($seller->fresh()->wallet->balance)->toEqual(600.00);

    // Verify append-only wallet ledger transaction recorded
    $this->assertDatabaseHas('wallet_transactions', [
        'wallet_id' => $seller->wallet->id,
        'type' => 'credit',
        'amount' => 500.00,
        'reference' => $paymentId,
        'balance_after' => 600.00,
    ]);

    // Verify webhook event timestamp marked
    expect($webhookEvent->fresh()->processed_at)->not->toBeNull();
});

test('duplicate webhook event is ignored and does not dispatch job or double credit', function () {
    Queue::fake();

    $seller = User::factory()->seller()->create();
    $seller->wallet->update(['balance' => 200.00]);

    $eventId = 'evt_dup_' . uniqid();
    $paymentId = 'pay_dup_' . uniqid();

    // Pre-create existing webhook event to simulate duplicate delivery
    WebhookEvent::create([
        'event_id' => $eventId,
        'payload' => ['id' => $eventId],
        'processed_at' => now(),
    ]);

    $payload = [
        'event' => 'payment.captured',
        'event_id' => $eventId,
        'payload' => [
            'payment' => [
                'entity' => [
                    'id' => $paymentId,
                    'amount' => 30000,
                    'notes' => ['seller_id' => (string) $seller->id],
                ],
            ],
        ],
    ];

    $raw = json_encode($payload);
    $secret = 'whsec_test_secret';
    config(['services.razorpay.webhook_secret' => $secret]);
    $signature = hash_hmac('sha256', $raw, $secret);

    $response = $this->call(
        'POST',
        '/api/webhooks/razorpay',
        [],
        [],
        [],
        ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $signature],
        $raw
    );

    $response->assertStatus(200)
        ->assertJson([
            'status' => 'already_processed',
            'message' => 'Webhook event already processed.',
        ]);

    // Assert no new job was dispatched for duplicate event
    Queue::assertNotPushed(ProcessRazorpayWebhook::class);

    // Balance remains unchanged
    expect($seller->fresh()->wallet->balance)->toEqual(200.00);
});

test('job failure retry configuration and failed logging', function () {
    Log::spy();

    $webhookEvent = WebhookEvent::create([
        'event_id' => 'evt_fail_' . uniqid(),
        'payload' => ['event' => 'payment.captured'],
        'processed_at' => null,
    ]);

    $job = new ProcessRazorpayWebhook($webhookEvent);

    // Verify retry properties
    expect($job->tries)->toBe(3)
        ->and($job->backoff)->toBe([10, 60, 300]);

    // Trigger failure callback
    $exception = new RuntimeException('Redis connection dropped or upstream timeout');
    $job->failed($exception);

    // Verify error was logged with context
    Log::shouldHaveReceived('error')
        ->once()
        ->with('Razorpay webhook processing failed.', \Mockery::on(function ($context) use ($webhookEvent) {
            return ($context['event_id'] ?? null) === $webhookEvent->event_id
                && str_contains($context['exception'] ?? '', 'Redis connection dropped');
        }));
});

test('process razorpay webhook uses redis queue driver in production', function () {
    config(['queue.default' => 'redis']);

    $webhookEvent = WebhookEvent::create([
        'event_id' => 'evt_redis_' . uniqid(),
        'payload' => ['event' => 'payment.captured'],
        'processed_at' => null,
    ]);

    $job = new ProcessRazorpayWebhook($webhookEvent);

    expect($job->connection)->toBe('redis');
});
