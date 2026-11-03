<?php

use App\Models\CourierApiLog;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Couriers\CourierManager;
use App\Services\Couriers\DTOs\RateCalculationDTO;
use App\Services\Couriers\Exceptions\CourierApiException;
use App\Services\Pincode\PincodeService;
use App\Services\Rates\RateAggregatorService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Cache::flush();
});

test('courier adapter handles success with Http::fake and logs api audit', function () {
    Http::fake([
        '*/mock/courier-a/rates' => Http::response([
            'courier_code' => 'COURIER_A',
            'total_charge' => 125.00,
            'eta_days' => 3,
            'service_tier' => 'Standard Express',
        ], 200),
    ]);

    $manager = app(CourierManager::class);
    $adapter = $manager->getCourier('courier-a');

    $dto = new RateCalculationDTO('110001', '400001', 500, 'prepaid');
    $rate = $adapter->calculateRate($dto);

    expect($rate->courier)->toBe('courier-a')
        ->and($rate->rate)->toBe(125.00)
        ->and($rate->estimatedDays)->toBe(3);

    $this->assertDatabaseHas('courier_api_logs', [
        'courier' => 'courier-a',
        'status_code' => 200,
        'success' => true,
    ]);
});

test('courier aggregator handles malformed json gracefully by issuing warnings', function () {
    app(PincodeService::class);
    $this->mock(PincodeService::class, function ($mock) {
        $mock->shouldReceive('isValid')->andReturn(true);
    });

    Http::fake([
        '*/mock/courier-a/rates' => Http::response('NOT-A-JSON-OR-CORRUPT-PAYLOAD', 200, ['Content-Type' => 'text/html']),
        '*/mock/courier-b/rates' => Http::response([
            'carrier' => 'FastTrack-B',
            'pricing' => ['total_amount' => 110.00],
            'transit_time_days' => 4,
        ], 200),
        '*/mock/courier-c/rates' => Http::response(['unexpected' => 'missing_all_required_keys'], 200),
    ]);

    $aggregator = app(RateAggregatorService::class);
    $dto = new RateCalculationDTO('110001', '400001', 500, 'prepaid');
    $result = $aggregator->getRates($dto);

    // FastTrack-B succeeds, malformed couriers yield warnings
    expect($result['rates'])->toHaveCount(1)
        ->and($result['rates'][0]['courier'])->toBe('courier-b')
        ->and(count($result['warnings']))->toBeGreaterThanOrEqual(1);
});

test('courier adapter handles timeout and logs failed audit', function () {
    Http::fake([
        '*/mock/courier-a/rates' => function () {
            throw new \Illuminate\Http\Client\ConnectionException('Connection timed out');
        },
    ]);

    $manager = app(CourierManager::class);
    $adapter = $manager->getCourier('courier-a');

    $dto = new RateCalculationDTO('110001', '400001', 500, 'prepaid');

    expect(fn () => $adapter->calculateRate($dto))
        ->toThrow(CourierApiException::class);

    $this->assertDatabaseHas('courier_api_logs', [
        'courier' => 'courier-a',
        'success' => false,
    ]);
});

test('pincode service gracefully degrades on postal api failure', function () {
    Http::fake([
        'https://api.postalpincode.in/pincode/110001' => Http::response('Upstream 500 Internal Error', 500),
    ]);

    $service = app(PincodeService::class);
    $lookup = $service->lookup('110001');

    // Valid syntax allows graceful checkout fallback without blocking users
    expect($lookup['valid'])->toBeTrue()
        ->and($lookup['is_fallback'])->toBeTrue()
        ->and($lookup['pincode'])->toBe('110001');
});

test('shipment booking rejects with 402 when seller has insufficient balance', function () {
    $seller = User::factory()->seller()->create();
    $seller->wallet->update(['balance' => 50.00]); // Less than 120.00 required

    Sanctum::actingAs($seller);

    $this->mock(PincodeService::class, function ($mock) {
        $mock->shouldReceive('isValid')->andReturn(true);
    });

    $response = $this->postJson('/api/v1/shipments', [
        'courier' => 'courier-a',
        'pickup_pincode' => '110001',
        'delivery_pincode' => '400001',
        'weight_grams' => 500,
        'payment_mode' => 'prepaid',
        'amount' => 120.00,
    ]);

    $response->assertStatus(402)
        ->assertJsonStructure(['message']);

    $this->assertDatabaseMissing('shipments', [
        'seller_id' => $seller->id,
        'amount' => 120.00,
    ]);
});

test('seller cannot see another sellers shipments due to global scope', function () {
    $seller1 = User::factory()->seller()->create();
    $seller2 = User::factory()->seller()->create();

    $shipment1 = Shipment::factory()->create([
        'seller_id' => $seller1->id,
        'awb' => 'AWB-SELLER-1-' . uniqid(),
    ]);

    $shipment2 = Shipment::factory()->create([
        'seller_id' => $seller2->id,
        'awb' => 'AWB-SELLER-2-' . uniqid(),
    ]);

    Sanctum::actingAs($seller1);

    // List shipments
    $response = $this->getJson('/api/v1/shipments');
    $response->assertStatus(200);

    $awbs = collect($response->json('data'))->pluck('awb')->all();
    expect($awbs)->toContain($shipment1->awb)
        ->and($awbs)->not->toContain($shipment2->awb);

    // Direct access to other seller's shipment returns 404
    $directResponse = $this->getJson("/api/v1/shipments/{$shipment2->id}");
    $directResponse->assertStatus(404);
});

test('admin can see shipments across all sellers', function () {
    $admin = User::factory()->admin()->create();
    $sellerA = User::factory()->seller()->create();
    $sellerB = User::factory()->seller()->create();

    $sA = Shipment::factory()->create([
        'seller_id' => $sellerA->id,
        'awb' => 'AWB-ADMIN-SELLER-A-' . uniqid(),
    ]);

    $sB = Shipment::factory()->create([
        'seller_id' => $sellerB->id,
        'awb' => 'AWB-ADMIN-SELLER-B-' . uniqid(),
    ]);

    Sanctum::actingAs($admin);

    $response = $this->getJson('/api/v1/shipments');
    $response->assertStatus(200);

    $awbs = collect($response->json('data'))->pluck('awb')->all();
    expect($awbs)->toContain($sA->awb)
        ->and($awbs)->toContain($sB->awb);
});
