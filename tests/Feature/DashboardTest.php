<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_seller_views_scoped_dashboard_metrics(): void
    {
        $seller = User::factory()->seller()->create();
        $otherSeller = User::factory()->seller()->create();

        Shipment::factory()->create([
            'seller_id' => $seller->id,
            'status' => 'delivered',
            'amount' => 150.00,
            'created_at' => now()->subDays(1),
        ]);

        Shipment::factory()->create([
            'seller_id' => $otherSeller->id,
            'status' => 'delivered',
            'amount' => 300.00,
            'created_at' => now()->subDays(1),
        ]);

        Sanctum::actingAs($seller);

        $response = $this->getJson('/api/v1/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('data.scope', 'seller')
            ->assertJsonStructure([
                'data' => [
                    'scope',
                    'cached_at',
                    'status_counts' => ['booked', 'in_transit', 'delivered', 'cancelled'],
                    'revenue_per_day' => [
                        '*' => ['date', 'shipments_count', 'total_revenue'],
                    ],
                ],
            ]);

        // Seller should only have 1 delivered shipment and 150 revenue
        $this->assertEquals(1, $response->json('data.status_counts.delivered'));
    }

    public function test_admin_views_global_dashboard_metrics(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/dashboard');

        $response->assertStatus(200)
            ->assertJsonPath('data.scope', 'global')
            ->assertJsonStructure([
                'data' => [
                    'scope',
                    'cached_at',
                    'status_counts',
                    'revenue_per_day',
                ],
            ]);
    }
}
