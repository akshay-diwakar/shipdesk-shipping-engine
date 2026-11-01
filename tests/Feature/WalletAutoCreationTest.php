<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class WalletAutoCreationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seller_registration_auto_creates_wallet(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'New Seller',
            'email' => 'seller_wallet_' . uniqid() . '@example.com',
            'password' => 'password123',
            'role' => 'seller',
        ]);

        $response->assertStatus(201);
        $userId = $response->json('user.id');

        $this->assertDatabaseHas('wallets', [
            'seller_id' => $userId,
            'balance' => 0.00,
        ]);
    }

    public function test_admin_registration_does_not_create_wallet(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'New Admin',
            'email' => 'admin_wallet_' . uniqid() . '@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertStatus(201);
        $userId = $response->json('user.id');

        $this->assertDatabaseMissing('wallets', [
            'seller_id' => $userId,
        ]);
    }
}
