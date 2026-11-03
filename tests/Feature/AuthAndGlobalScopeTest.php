<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthAndGlobalScopeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_register_as_seller(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'John Seller',
            'email' => 'seller@example.com',
            'password' => 'secret123',
            'role' => 'seller',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'user' => ['id', 'name', 'email', 'role'],
                'token',
            ])
            ->assertJsonPath('user.role', 'seller');

        $this->assertDatabaseHas('users', [
            'email' => 'seller@example.com',
            'role' => 'seller',
        ]);
    }

    public function test_user_can_login_and_access_me_profile(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => bcrypt('password123'),
            'role' => 'seller',
        ]);

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com',
            'password' => 'password123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonStructure(['token', 'user']);

        $token = $loginResponse->json('token');

        $meResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me');

        $meResponse->assertStatus(200)
            ->assertJsonPath('user.email', 'login@example.com');
    }

    public function test_seller_only_sees_their_own_shipments_via_global_scope(): void
    {
        $seller1 = User::factory()->seller()->create();
        $seller2 = User::factory()->seller()->create();

        $shipment1 = Shipment::factory()->create(['seller_id' => $seller1->id, 'awb' => 'AWB-1']);
        $shipment2 = Shipment::factory()->create(['seller_id' => $seller2->id, 'awb' => 'AWB-2']);

        Sanctum::actingAs($seller1);

        $response = $this->getJson('/api/v1/shipments');

        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertCount(1, $data);
        $this->assertEquals('AWB-1', $data[0]['awb']);

        // Directly accessing other seller's shipment should return 404 due to the global scope
        $otherResponse = $this->getJson("/api/v1/shipments/{$shipment2->id}");
        $otherResponse->assertStatus(404);
    }

    public function test_admin_can_see_all_shipments_unscoped(): void
    {
        $admin = User::factory()->admin()->create();
        $seller1 = User::factory()->seller()->create();
        $seller2 = User::factory()->seller()->create();

        Shipment::factory()->create(['seller_id' => $seller1->id, 'awb' => 'AWB-ADMIN-1']);
        Shipment::factory()->create(['seller_id' => $seller2->id, 'awb' => 'AWB-ADMIN-2']);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/shipments?awb=AWB-ADMIN');

        $response->assertStatus(200);
        $data = $response->json('data');

        $awbs = collect($data)->pluck('awb')->all();
        $this->assertContains('AWB-ADMIN-1', $awbs);
        $this->assertContains('AWB-ADMIN-2', $awbs);
    }
}
