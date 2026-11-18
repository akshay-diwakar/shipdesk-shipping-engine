<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WalletEndpointsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seller_can_view_wallet_balance_and_paginated_transactions(): void
    {
        $seller = User::factory()->seller()->create();
        $wallet = $seller->wallet;
        $wallet->update(['balance' => 500.00]);

        WalletTransaction::factory()->create([
            'wallet_id' => $wallet->id,
            'type' => 'credit',
            'amount' => 500.00,
            'reference' => 'INITIAL-CREDIT',
            'balance_after' => 500.00,
        ]);

        Sanctum::actingAs($seller);

        $response = $this->getJson('/api/v1/wallet');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'balance',
                'transactions' => [
                    'data' => [
                        '*' => ['id', 'type', 'amount', 'reference', 'balance_after', 'created_at'],
                    ],
                    'meta' => ['current_page', 'per_page', 'total'],
                ],
            ]);

        $this->assertEquals(500.00, $response->json('balance'));
        $this->assertCount(1, $response->json('transactions.data'));
        $this->assertEquals('INITIAL-CREDIT', $response->json('transactions.data.0.reference'));
    }

    public function test_wallet_verify_rejects_invalid_signature(): void
    {
        $seller = User::factory()->seller()->create();
        Sanctum::actingAs($seller);

        $response = $this->postJson('/api/v1/wallet/verify', [
            'razorpay_order_id' => 'order_test_123',
            'razorpay_payment_id' => 'pay_test_456',
            'razorpay_signature' => 'invalid_signature_hash',
            'amount' => 500,
        ]);

        $response->assertStatus(400)
            ->assertJson(['message' => 'Invalid payment signature. Verification failed.']);
    }

    public function test_wallet_verify_credits_wallet_on_valid_signature_and_is_idempotent(): void
    {
        $seller = User::factory()->seller()->create();
        Sanctum::actingAs($seller);

        $secret = config('services.razorpay.secret') ?? env('RAZORPAY_KEY_SECRET', 'test_secret');
        config(['services.razorpay.secret' => $secret]);

        $orderId = 'order_test_' . uniqid();
        $paymentId = 'pay_test_' . uniqid();
        $validSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);

        $response = $this->postJson('/api/v1/wallet/verify', [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $validSignature,
            'amount' => 250.00,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Payment verified and wallet credited successfully.',
                'balance' => 250.00,
            ]);

        $this->assertDatabaseHas('wallets', [
            'seller_id' => $seller->id,
            'balance' => 250.00,
        ]);

        $this->assertDatabaseHas('wallet_transactions', [
            'type' => 'credit',
            'amount' => 250.00,
            'reference' => $paymentId,
            'balance_after' => 250.00,
        ]);

        // Verify idempotency: Repeating the exact same payment does NOT double-credit
        $repeatResponse = $this->postJson('/api/v1/wallet/verify', [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $validSignature,
            'amount' => 250.00,
        ]);

        $repeatResponse->assertStatus(200);
        $this->assertEquals(250.00, $repeatResponse->json('balance'));
        $this->assertEquals(1, WalletTransaction::where('reference', $paymentId)->count());
    }

    public function test_razorpay_webhook_rejects_invalid_signature(): void
    {
        config(['services.razorpay.webhook_secret' => 'whsec_secret_key_123']);

        $payload = json_encode(['event' => 'payment.captured', 'id' => 'evt_test_123']);

        $response = $this->call(
            'POST',
            '/api/webhooks/razorpay',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_RAZORPAY_SIGNATURE' => 'invalid_signature_hash',
            ],
            $payload
        );

        $response->assertStatus(400)
            ->assertJson(['message' => 'Invalid webhook signature.']);
    }

    public function test_razorpay_webhook_processes_payment_captured_and_is_idempotent(): void
    {
        $seller = User::factory()->seller()->create();
        $webhookSecret = 'whsec_secret_key_123';
        config(['services.razorpay.webhook_secret' => $webhookSecret]);

        $eventId = 'evt_test_' . uniqid();
        $paymentId = 'pay_wh_' . uniqid();

        $payloadArray = [
            'entity' => 'event',
            'event' => 'payment.captured',
            'event_id' => $eventId,
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => $paymentId,
                        'amount' => 75000, // 750.00 INR in paise
                        'currency' => 'INR',
                        'status' => 'captured',
                        'notes' => [
                            'seller_id' => (string) $seller->id,
                        ],
                    ],
                ],
            ],
        ];

        $rawPayload = json_encode($payloadArray);
        $signature = hash_hmac('sha256', $rawPayload, $webhookSecret);

        // 1. First webhook delivery
        $response = $this->call(
            'POST',
            '/api/webhooks/razorpay',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
            ],
            $rawPayload
        );

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        // Verify wallet credited 750.00
        $this->assertDatabaseHas('wallets', [
            'seller_id' => $seller->id,
            'balance' => 750.00,
        ]);

        $this->assertDatabaseHas('wallet_transactions', [
            'type' => 'credit',
            'amount' => 750.00,
            'reference' => $paymentId,
            'balance_after' => 750.00,
        ]);

        $this->assertDatabaseHas('webhook_events', [
            'event_id' => $eventId,
        ]);

        // 2. Webhook retry (same payload delivered a second time)
        $retryResponse = $this->call(
            'POST',
            '/api/webhooks/razorpay',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_RAZORPAY_SIGNATURE' => $signature,
            ],
            $rawPayload
        );

        $retryResponse->assertStatus(200)
            ->assertJson([
                'status' => 'already_processed',
                'message' => 'Webhook event already processed.',
            ]);

        // Verify balance is STILL 750.00 (not double credited to 1500)
        $this->assertDatabaseHas('wallets', [
            'seller_id' => $seller->id,
            'balance' => 750.00,
        ]);

        $this->assertEquals(1, WalletTransaction::where('reference', $paymentId)->count());
    }
}
