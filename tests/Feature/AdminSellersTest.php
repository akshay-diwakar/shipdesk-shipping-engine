<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminSellersTest extends TestCase
{
    use DatabaseTransactions;

    public function test_unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson('/api/v1/admin/sellers');
        $response->assertStatus(401);
    }

    public function test_seller_is_forbidden_from_admin_sellers_endpoint(): void
    {
        $seller = User::factory()->seller()->create();
        Sanctum::actingAs($seller);

        $response = $this->getJson('/api/v1/admin/sellers');
        $response->assertStatus(403)
            ->assertJsonPath('message', 'Forbidden. Administrator access is required.');
    }

    public function test_admin_can_list_sellers_with_wallet_balance(): void
    {
        $admin = User::factory()->admin()->create();
        $seller = User::factory()->seller()->create(['email' => 'admin_test_seller@shipdesk.test']);
        $seller->wallet->update(['balance' => 750.50]);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/admin/sellers');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'email', 'role', 'wallet_balance', 'created_at'],
                ],
                'links',
                'meta',
            ]);

        $sellerRow = collect($response->json('data'))->firstWhere('email', 'admin_test_seller@shipdesk.test');
        $this->assertNotNull($sellerRow);
        $this->assertEquals(750.50, $sellerRow['wallet_balance']);
        $this->assertEquals('seller', $sellerRow['role']);
    }
}
