<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentFiltersAndCursorPaginationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seller_can_filter_shipments_by_status_and_awb_with_cursor_pagination(): void
    {
        $seller = User::factory()->seller()->create();
        Sanctum::actingAs($seller);

        $s1 = Shipment::factory()->create([
            'seller_id' => $seller->id,
            'status' => 'delivered',
            'awb' => 'AWB-TEST-DELIVERED-001',
            'created_at' => now()->subDays(2),
        ]);

        $s2 = Shipment::factory()->create([
            'seller_id' => $seller->id,
            'status' => 'booked',
            'awb' => 'AWB-TEST-BOOKED-002',
            'created_at' => now(),
        ]);

        // Filter by status=delivered
        $response = $this->getJson('/api/v1/shipments?status=delivered');
        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertTrue(collect($data)->every(fn ($item) => $item['status'] === 'delivered'));
        $this->assertContains('AWB-TEST-DELIVERED-001', collect($data)->pluck('awb')->all());

        // Filter by AWB partial match
        $awbResponse = $this->getJson('/api/v1/shipments?awb=BOOKED-002');
        $awbResponse->assertStatus(200);
        $awbData = $awbResponse->json('data');

        $this->assertCount(1, $awbData);
        $this->assertEquals('AWB-TEST-BOOKED-002', $awbData[0]['awb']);

        // Assert cursor pagination meta exists
        $this->assertArrayHasKey('meta', $response->json());
        $this->assertArrayHasKey('links', $response->json());
    }

    public function test_admin_sees_all_filtered_shipments(): void
    {
        $admin = User::factory()->admin()->create();
        $seller1 = User::factory()->seller()->create();
        $seller2 = User::factory()->seller()->create();

        Shipment::factory()->create([
            'seller_id' => $seller1->id,
            'awb' => 'AWB-ADMIN-FILTER-1',
            'status' => 'in_transit',
        ]);

        Shipment::factory()->create([
            'seller_id' => $seller2->id,
            'awb' => 'AWB-ADMIN-FILTER-2',
            'status' => 'in_transit',
        ]);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/shipments?status=in_transit&awb=ADMIN-FILTER');
        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(2, $data);
        $awbs = collect($data)->pluck('awb')->all();
        $this->assertContains('AWB-ADMIN-FILTER-1', $awbs);
        $this->assertContains('AWB-ADMIN-FILTER-2', $awbs);
    }
}
