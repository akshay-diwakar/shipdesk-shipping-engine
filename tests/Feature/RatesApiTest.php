<?php

namespace Tests\Feature;

use App\Models\CourierApiLog;
use App\Services\Pincode\PincodeService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RatesApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_rates_endpoint_validates_pincodes_via_pincode_service(): void
    {
        $initialLogs = CourierApiLog::whereIn('courier', ['courier-a', 'courier-b', 'courier-c'])->count();

        $this->mock(PincodeService::class, function ($mock) {
            $mock->shouldReceive('isValid')
                ->with('999999')
                ->andReturn(false);
            $mock->shouldReceive('isValid')
                ->with('110001')
                ->andReturn(true);
        });

        $response = $this->getJson('/api/v1/rates?pickup_pincode=110001&delivery_pincode=999999&weight=500&payment_mode=prepaid');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['delivery_pincode']);
    }

    public function test_rates_endpoint_calls_couriers_in_parallel_and_sorts_by_price(): void
    {
        $initialLogs = CourierApiLog::whereIn('courier', ['courier-a', 'courier-b', 'courier-c'])->count();

        $this->mock(PincodeService::class, function ($mock) {
            $mock->shouldReceive('isValid')->andReturn(true);
        });

        Http::fake([
            '*/mock/courier-a/rates' => Http::response([
                'courier_code' => 'COURIER_A',
                'total_charge' => 150.00,
                'eta_days' => 3,
                'service_tier' => 'Express',
            ], 200),
            '*/mock/courier-b/rates' => Http::response([
                'carrier' => 'FastTrack-B',
                'pricing' => ['total_amount' => 110.00],
                'transit_time_days' => 4,
            ], 200),
            '*/mock/courier-c/rates' => Http::response([
                'provider' => 'Courier-C-Prime',
                'quote' => ['cost' => 135.00],
                'expected_delivery_days' => 2,
            ], 200),
        ]);

        $response = $this->getJson('/api/v1/rates?pickup_pincode=110001&delivery_pincode=400001&weight=500&payment_mode=prepaid');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['courier', 'courier_name', 'rate', 'estimated_days', 'service_type'],
                ],
                'warnings',
            ]);

        $data = $response->json('data');
        $this->assertCount(3, $data);

        // Assert rates are sorted by price ascending: 110.00, 135.00, 150.00
        $this->assertEquals('courier-b', $data[0]['courier']);
        $this->assertEquals(110.00, $data[0]['rate']);

        $this->assertEquals('courier-c', $data[1]['courier']);
        $this->assertEquals(135.00, $data[1]['rate']);

        $this->assertEquals('courier-a', $data[2]['courier']);
        $this->assertEquals(150.00, $data[2]['rate']);

        $this->assertEmpty($response->json('warnings'));

        // Assert logs were recorded for each courier
        $this->assertEquals($initialLogs + 3, CourierApiLog::whereIn('courier', ['courier-a', 'courier-b', 'courier-c'])->count());
    }

    public function test_rates_endpoint_returns_partial_results_with_warnings_when_a_courier_fails(): void
    {
        $initialLogs = CourierApiLog::whereIn('courier', ['courier-a', 'courier-b', 'courier-c'])->count();

        $this->mock(PincodeService::class, function ($mock) {
            $mock->shouldReceive('isValid')->andReturn(true);
        });

        Http::fake([
            '*/mock/courier-a/rates' => Http::response([
                'courier_code' => 'COURIER_A',
                'total_charge' => 120.00,
                'eta_days' => 3,
            ], 200),
            '*/mock/courier-b/rates' => Http::response(['error' => 'Gateway timeout'], 504),
            '*/mock/courier-c/rates' => Http::response([
                'provider' => 'Courier-C-Prime',
                'quote' => ['cost' => 140.00],
                'expected_delivery_days' => 2,
            ], 200),
        ]);

        $response = $this->getJson('/api/v1/rates?pickup_pincode=110001&delivery_pincode=400001&weight=500&payment_mode=prepaid');

        $response->assertStatus(200);

        $data = $response->json('data');
        $warnings = $response->json('warnings');

        $this->assertCount(2, $data);
        $this->assertCount(1, $warnings);
        $this->assertStringContainsString('FastTrack B unavailable', $warnings[0]);
    }
}
