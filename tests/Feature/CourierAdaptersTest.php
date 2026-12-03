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

    public function test_delhivery_calculates_rate_and_logs_api_call(): void
    {
        Http::fake([
            '*/mock/delhivery/rates' => Http::response([
                'courier_code' => 'DELHIVERY',
                'total_charge' => 120.50,
                'eta_days' => 3,
                'service_tier' => 'Standard Express',
            ], 200),
        ]);

        $adapter = $this->manager->getCourier('delhivery');
        $dto = new RateCalculationDTO('110001', '400001', 1000, 'prepaid');

        $result = $adapter->calculateRate($dto);

        $this->assertEquals('delhivery', $result->courier);
        $this->assertEquals('Delhivery', $result->courierName);
        $this->assertEquals(120.50, $result->rate);
        $this->assertEquals(3, $result->estimatedDays);

        $this->assertDatabaseHas('courier_api_logs', [
            'courier' => 'delhivery',
            'status_code' => 200,
            'success' => true,
        ]);
    }

    public function test_bluedart_books_shipment_and_normalizes_dto(): void
    {
        Http::fake([
            '*/mock/bluedart/bookings' => Http::response([
                'carrier' => 'BlueDart-Surface',
                'consignment_id' => 'BD-998877',
                'state' => 'CONFIRMED',
                'total_billed' => 110.00,
            ], 200),
        ]);

        $adapter = $this->manager->getCourier('bluedart');
        $dto = new BookingDTO('bluedart', '110001', '400001', 1000, 'prepaid', 110.00);

        $result = $adapter->bookShipment($dto);

        $this->assertEquals('bluedart', $result->courier);
        $this->assertEquals('BD-998877', $result->awb);
        $this->assertEquals('booked', $result->status);
        $this->assertEquals(110.00, $result->amount);

        $this->assertDatabaseHas('courier_api_logs', [
            'courier' => 'bluedart',
            'status_code' => 200,
            'success' => true,
        ]);
    }

    public function test_dtdc_retries_and_logs_failed_call_on_error(): void
    {
        Http::fake([
            '*/mock/dtdc/rates' => Http::sequence()
                ->push(['error' => 'temporary error'], 500)
                ->push(['error' => 'server still down'], 500)
                ->push(['error' => 'final failure'], 500),
        ]);

        $adapter = $this->manager->getCourier('dtdc');
        $dto = new RateCalculationDTO('110001', '400001', 1000, 'prepaid');

        $this->expectException(CourierApiException::class);

        try {
            $adapter->calculateRate($dto);
        } finally {
            $this->assertDatabaseHas('courier_api_logs', [
                'courier' => 'dtdc',
                'status_code' => 500,
                'success' => false,
            ]);
        }
    }
}
