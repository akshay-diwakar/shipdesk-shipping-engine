<?php

namespace Tests\Feature;

use App\Models\CourierApiLog;
use App\Services\Couriers\CourierManager;
use App\Services\Couriers\DTOs\BookingDTO;
use App\Services\Couriers\DTOs\RateCalculationDTO;
use App\Services\Couriers\Exceptions\CourierApiException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CourierAdaptersTest extends TestCase
{
    use DatabaseTransactions;

    protected CourierManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = app(CourierManager::class);
    }

    public function test_courier_a_calculates_rate_and_logs_api_call(): void
    {
        Http::fake([
            '*/mock/courier-a/rates' => Http::response([
                'courier_code' => 'COURIER_A',
                'total_charge' => 120.50,
                'eta_days' => 3,
                'service_tier' => 'Standard Express',
            ], 200),
        ]);

        $adapter = $this->manager->getCourier('courier-a');
        $dto = new RateCalculationDTO('110001', '400001', 1000, 'prepaid');

        $result = $adapter->calculateRate($dto);

        $this->assertEquals('courier-a', $result->courier);
        $this->assertEquals(120.50, $result->rate);
        $this->assertEquals(3, $result->estimatedDays);

        $this->assertDatabaseHas('courier_api_logs', [
            'courier' => 'courier-a',
            'status_code' => 200,
            'success' => true,
        ]);
    }

    public function test_courier_b_books_shipment_and_normalizes_dto(): void
    {
        Http::fake([
            '*/mock/courier-b/bookings' => Http::response([
                'carrier' => 'FastTrack-B',
                'consignment_id' => 'CB-998877',
                'state' => 'CONFIRMED',
                'total_billed' => 110.00,
            ], 200),
        ]);

        $adapter = $this->manager->getCourier('courier-b');
        $dto = new BookingDTO('courier-b', '110001', '400001', 1000, 'prepaid', 110.00);

        $result = $adapter->bookShipment($dto);

        $this->assertEquals('courier-b', $result->courier);
        $this->assertEquals('CB-998877', $result->awb);
        $this->assertEquals('booked', $result->status);
        $this->assertEquals(110.00, $result->amount);

        $this->assertDatabaseHas('courier_api_logs', [
            'courier' => 'courier-b',
            'status_code' => 200,
            'success' => true,
        ]);
    }

    public function test_courier_c_retries_and_logs_failed_call_on_error(): void
    {
        Http::fake([
            '*/mock/courier-c/rates' => Http::sequence()
                ->push(['error' => 'temporary error'], 500)
                ->push(['error' => 'server still down'], 500)
                ->push(['error' => 'final failure'], 500),
        ]);

        $adapter = $this->manager->getCourier('courier-c');
        $dto = new RateCalculationDTO('110001', '400001', 1000, 'prepaid');

        $this->expectException(CourierApiException::class);

        try {
            $adapter->calculateRate($dto);
        } finally {
            $this->assertDatabaseHas('courier_api_logs', [
                'courier' => 'courier-c',
                'status_code' => 500,
                'success' => false,
            ]);
        }
    }
}
