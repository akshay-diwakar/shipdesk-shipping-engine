<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WalletTransaction;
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

    public function test_wallet_recharge_and_verify_stubs_return_todo(): void
    {
        $seller = User::factory()->seller()->create();
        Sanctum::actingAs($seller);

        $rechargeRes = $this->postJson('/api/v1/wallet/recharge', ['amount' => 500]);
        $rechargeRes->assertStatus(501)
            ->assertJsonPath('status', 'pending_implementation');

        $verifyRes = $this->postJson('/api/v1/wallet/verify', ['payment_id' => 'pay_123']);
        $verifyRes->assertStatus(501)
            ->assertJsonPath('status', 'pending_implementation');
    }

    public function test_razorpay_webhook_stub_returns_todo(): void
    {
        $response = $this->postJson('/api/webhooks/razorpay', [
            'event' => 'payment.captured',
        ]);

        $response->assertStatus(501)
            ->assertJsonPath('status', 'pending_implementation');
    }
}
